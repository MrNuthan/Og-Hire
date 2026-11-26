<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CandidateImportBatch;
use App\Models\CandidateImportRow;
use App\Models\CandidateStageHistory;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CandidateImportService
{
    public function __construct(private readonly PhoneNormalizationService $phoneService)
    {
    }

    /**
     * Run a non-destructive dry-run preview and persist the batch & row classifications.
     */
    public function dryRun(User $actor, array $rows, string $fileName = 'import.csv', ?string $countryCode = null): array
    {
        $designationMap = $this->buildLooseDesignationMap();

        $existingActiveByMobile = Candidate::query()
            ->where('is_active', true)
            ->whereNotNull('mobile_normalized')
            ->get(['id', 'public_id', 'mobile_normalized'])
            ->keyBy('mobile_normalized');

        $seenMobilesInBatch = [];
        $previewRows = [];
        $summary = [
            'total' => count($rows),
            'create' => 0,
            'update' => 0,
            'duplicate_inactive' => 0,
            'skipped' => 0,
            'missing_mobile' => 0,
        ];

        foreach ($rows as $index => $rawRow) {
            $rowNo = $index + 1;
            $name = trim((string) ($rawRow['name'] ?? ''));
            $phoneRaw = trim((string) ($rawRow['phone'] ?? $rawRow['mobile'] ?? ''));
            $desRaw = trim((string) ($rawRow['designation'] ?? ''));
            $email = trim((string) ($rawRow['email'] ?? ''));
            $city = trim((string) ($rawRow['city'] ?? ''));
            $rowCountryCode = $rawRow['country_code'] ?? $countryCode;

            $matchedDes = $this->matchDesignation($desRaw, $designationMap);
            $phone = $this->phoneService->normalize($phoneRaw, $rowCountryCode);

            if ($phone['has_missing_mobile']) {
                $summary['missing_mobile']++;
            }

            $action = 'CREATE';
            $reason = $phone['has_missing_mobile']
                ? 'Valid designation; missing mobile (excluded from call queue)'
                : 'New active candidate';
            $targetPublicId = null;

            if ($name === '') {
                $action = 'SKIP';
                $reason = 'Candidate name is required.';
            } elseif (!$matchedDes) {
                $action = 'SKIP';
                $reason = "Unrecognized or inactive designation '{$desRaw}'.";
            } elseif ($phone['error'] === 'MISSING_COUNTRY_CODE') {
                $action = 'SKIP';
                $reason = 'Missing country code (no + prefix and no batch country code provided).';
            } elseif ($phone['error'] === 'INVALID_PHONE_FORMAT') {
                $action = 'SKIP';
                $reason = 'Invalid phone number format.';
            } elseif ($phone['normalized'] !== null) {
                $norm = $phone['normalized'];
                if ($existingActiveByMobile->has($norm)) {
                    $existing = $existingActiveByMobile->get($norm);
                    $action = 'DUPLICATE_INACTIVE';
                    $targetPublicId = $existing->public_id;
                    $reason = "Duplicate of existing active candidate {$existing->public_id}; preserved as inactive.";
                } elseif (isset($seenMobilesInBatch[$norm])) {
                    $action = 'DUPLICATE_INACTIVE';
                    $targetPublicId = 'BATCH_ROW_' . $seenMobilesInBatch[$norm];
                    $reason = "Duplicate of row #{$seenMobilesInBatch[$norm]} in this batch; preserved as inactive.";
                } else {
                    $seenMobilesInBatch[$norm] = $rowNo;
                }
            }

            match ($action) {
                'CREATE' => $summary['create']++,
                'UPDATE' => $summary['update']++,
                'DUPLICATE_INACTIVE' => $summary['duplicate_inactive']++,
                default => $summary['skipped']++,
            };

            $previewRows[] = [
                'row_no' => $rowNo,
                'name' => $name,
                'phone' => $phone['normalized'] ?? $phoneRaw,
                'mobile_raw' => $phone['raw'],
                'mobile_normalized' => $phone['normalized'],
                'has_missing_mobile' => $phone['has_missing_mobile'],
                'designation_raw' => $desRaw,
                'matched_designation' => $matchedDes?->name,
                'matched_designation_id' => $matchedDes?->id,
                'email' => $email !== '' ? $email : null,
                'city' => $city !== '' ? $city : null,
                'action' => $action,
                'target_public_id' => $targetPublicId,
                'reason' => $reason,
            ];
        }

        $batch = DB::transaction(function () use ($actor, $fileName, $rows, $summary, $previewRows): CandidateImportBatch {
            $batch = CandidateImportBatch::query()->create([
                'uploaded_by_user_id' => $actor->id,
                'file_name' => $fileName,
                'file_hash' => hash('sha256', (string) json_encode($rows)),
                'status' => 'dry_run',
                'summary_json' => $summary,
            ]);

            foreach ($previewRows as $r) {
                CandidateImportRow::query()->create([
                    'batch_id' => $batch->id,
                    'row_number' => $r['row_no'],
                    'action' => strtolower($r['action']) === 'skip' ? 'skip' : strtolower($r['action']),
                    'raw_json' => $r,
                    'error_message' => $r['action'] === 'SKIP' ? mb_substr($r['reason'], 0, 255) : null,
                ]);
            }

            return $batch;
        });

        return [
            'batch_id' => $batch->public_id,
            'summary' => $summary,
            'rows' => $previewRows,
        ];
    }

    /**
     * Commit a previously dry-run batch (or supplied preview rows) atomically.
     */
    public function commit(User $actor, ?string $batchPublicId = null, array $rows = [], ?string $countryCode = null): array
    {
        $batch = null;
        if ($batchPublicId) {
            $batch = CandidateImportBatch::query()
                ->where('public_id', $batchPublicId)
                ->with('rows')
                ->firstOrFail();

            if ($batch->status === 'committed') {
                throw new ConflictHttpException('This import batch has already been committed.');
            }
        } else {
            $dry = $this->dryRun($actor, $rows, 'direct-import.csv', $countryCode);
            $batch = CandidateImportBatch::query()
                ->where('public_id', $dry['batch_id'])
                ->with('rows')
                ->firstOrFail();
        }

        return DB::transaction(function () use ($actor, $batch): array {
            $created = 0;
            $updated = 0;
            $inactivated = 0;
            $skipped = 0;

            $batchCreatedByRowNo = [];

            foreach ($batch->rows->sortBy('row_number') as $importRow) {
                $raw = $importRow->raw_json;
                $action = strtoupper((string) ($raw['action'] ?? $importRow->action));

                if ($action === 'SKIP') {
                    $skipped++;
                    continue;
                }

                if ($action === 'CREATE') {
                    $candidate = Candidate::query()->create([
                        'name' => $raw['name'],
                        'mobile_raw' => $raw['mobile_raw'] ?? null,
                        'mobile_normalized' => $raw['mobile_normalized'] ?? null,
                        'has_missing_mobile' => (bool) ($raw['has_missing_mobile'] ?? false),
                        'email' => $raw['email'] ?? null,
                        'city' => $raw['city'] ?? null,
                        'designation_id' => (int) $raw['matched_designation_id'],
                        'stage' => 'SOURCED',
                        'is_active' => true,
                    ]);

                    CandidateStageHistory::query()->create([
                        'candidate_id' => $candidate->id,
                        'from_stage' => null,
                        'to_stage' => 'SOURCED',
                        'cause' => "Imported in batch {$batch->public_id}",
                        'actor_user_id' => $actor->id,
                    ]);

                    $importRow->candidate_id = $candidate->id;
                    $importRow->save();

                    $batchCreatedByRowNo[(int) $importRow->row_number] = $candidate;
                    $created++;
                    continue;
                }

                if ($action === 'DUPLICATE_INACTIVE') {
                    $targetCandidate = null;
                    $targetRef = (string) ($raw['target_public_id'] ?? '');

                    if (str_starts_with($targetRef, 'BATCH_ROW_')) {
                        $origRowNo = (int) substr($targetRef, strlen('BATCH_ROW_'));
                        $targetCandidate = $batchCreatedByRowNo[$origRowNo] ?? null;
                    } elseif ($targetRef !== '') {
                        $targetCandidate = Candidate::query()->where('public_id', $targetRef)->first();
                    }

                    if (!$targetCandidate && !empty($raw['mobile_normalized'])) {
                        $targetCandidate = Candidate::query()
                            ->where('is_active', true)
                            ->where('mobile_normalized', $raw['mobile_normalized'])
                            ->first();
                    }

                    $dup = Candidate::query()->create([
                        'name' => $raw['name'],
                        'mobile_raw' => $raw['mobile_raw'] ?? null,
                        'mobile_normalized' => $raw['mobile_normalized'] ?? null,
                        'has_missing_mobile' => (bool) ($raw['has_missing_mobile'] ?? false),
                        'email' => $raw['email'] ?? null,
                        'city' => $raw['city'] ?? null,
                        'designation_id' => (int) $raw['matched_designation_id'],
                        'stage' => 'SOURCED',
                        'is_active' => false,
                        'inactive_reason' => 'Duplicate mobile number during CSV/Excel import',
                        'merged_into_candidate_id' => $targetCandidate?->id,
                    ]);

                    $importRow->candidate_id = $dup->id;
                    $importRow->save();

                    $inactivated++;
                }
            }

            $batch->status = 'committed';
            $batch->committed_at = now();
            $batch->save();

            return [
                'batch_id' => $batch->public_id,
                'created' => $created,
                'updated' => $updated,
                'inactivated' => $inactivated,
                'skipped' => $skipped,
            ];
        });
    }

    public function listBatches(): array
    {
        return CandidateImportBatch::query()
            ->with('uploadedBy')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (CandidateImportBatch $b) => [
                'id' => $b->public_id,
                'file_name' => $b->file_name,
                'status' => $b->status,
                'summary' => $b->summary_json,
                'uploaded_by' => $b->uploadedBy?->name,
                'committed_at' => $b->committed_at?->toIso8601String(),
                'created_at' => $b->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, Designation>
     */
    private function buildLooseDesignationMap(): array
    {
        $map = [];
        foreach (Designation::query()->where('is_active', true)->get() as $d) {
            $map[$this->normalizeKey($d->name)] = $d;
            $map[$this->normalizeKey($d->slug)] = $d;
        }

        return $map;
    }

    private function matchDesignation(string $raw, array $map): ?Designation
    {
        $key = $this->normalizeKey($raw);
        if ($key === '') {
            return null;
        }

        return $map[$key] ?? null;
    }

    private function normalizeKey(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($value))) ?? '';
    }
}
