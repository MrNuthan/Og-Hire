<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CandidateStageHistory;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CandidateService
{
    public const STAGES = [
        'SOURCED' => 'Sourced',
        'SCREENED' => 'Screened',
        'CALL_DONE' => 'Call done',
        'INTERVIEW' => 'In interviews',
        'OFFER' => 'Offer',
        'JOINED' => 'Joined',
        'UNREACHABLE' => 'Unreachable',
        'REJECTED' => 'Rejected',
    ];

    public function __construct(private readonly PhoneNormalizationService $phoneService)
    {
    }

    public function findByIdentifier(string|int $identifier): Candidate
    {
        return Candidate::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function resolveDesignation(string|int $identifier): Designation
    {
        $designation = Designation::query()
            ->where('public_id', (string) $identifier)
            ->orWhere('slug', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->first();

        if (!$designation) {
            throw ValidationException::withMessages([
                'd' => ['Selected designation was not found.'],
            ]);
        }

        return $designation;
    }

    /**
     * List candidates with search, filters, sorting, pagination, and capability scoping.
     *
     * @return array{count:int, page:int, page_size:int, num_pages:int, results:\Illuminate\Support\Collection}
     */
    public function list(User $actor, array $filters): array
    {
        $query = Candidate::query()
            ->with(['designation', 'assignedTo', 'mergedInto']);

        if (!$actor->hasCapability('can_view_all_candidates')) {
            $query->where('assigned_to_user_id', $actor->id);
        }

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('candidates.name', 'like', $term)
                    ->orWhere('candidates.public_id', 'like', $term)
                    ->orWhere('candidates.email', 'like', $term)
                    ->orWhere('candidates.mobile_normalized', 'like', $term)
                    ->orWhere('candidates.mobile_raw', 'like', $term)
                    ->orWhere('candidates.city', 'like', $term);
            });
        }

        if (!empty($filters['designation'])) {
            $des = $filters['designation'];
            $query->whereHas('designation', function ($q) use ($des): void {
                $q->where('public_id', $des)
                    ->orWhere('slug', $des)
                    ->when(is_numeric($des), fn ($q2) => $q2->orWhere('id', (int) $des));
            });
        }

        if (!empty($filters['stage'])) {
            $query->where('candidates.stage', (string) $filters['stage']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'active') {
                $query->where('candidates.is_active', true);
            } elseif ($filters['status'] === 'inactive') {
                $query->where('candidates.is_active', false);
            }
        }

        if (!empty($filters['missing_mobile']) && filter_var($filters['missing_mobile'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('candidates.has_missing_mobile', true);
        }

        $ordering = (string) ($filters['ordering'] ?? 'name');
        $desc = str_starts_with($ordering, '-');
        $field = ltrim($ordering, '-');
        $dir = $desc ? 'desc' : 'asc';

        match ($field) {
            'stage' => $query->orderBy('candidates.stage', $dir),
            'phone' => $query->orderBy('candidates.mobile_normalized', $dir),
            'attempts' => $query->orderBy('candidates.call_attempts', $dir),
            'created_at' => $query->orderBy('candidates.created_at', $dir),
            'designation' => $query->leftJoin('designations as d_sort', 'd_sort.id', '=', 'candidates.designation_id')
                ->select('candidates.*')
                ->orderBy('d_sort.name', $dir),
            'owner' => $query->leftJoin('users as u_sort', 'u_sort.id', '=', 'candidates.assigned_to_user_id')
                ->select('candidates.*')
                ->orderBy('u_sort.name', $dir),
            default => $query->orderBy('candidates.name', $dir),
        };

        $pageSize = max(1, min(100, (int) ($filters['page_size'] ?? 10)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $paginator = $query->paginate($pageSize, ['*'], 'page', $page);

        return [
            'count' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
            'num_pages' => max(1, $paginator->lastPage()),
            'results' => $paginator->getCollection(),
        ];
    }

    public function create(User $actor, array $data): Candidate
    {
        $phone = $this->normalizeOrFail(
            $data['phone'] ?? $data['mobile_raw'] ?? null,
            $data['country_code'] ?? null
        );

        $designation = $this->resolveDesignation($data['designation_id'] ?? $data['d']);
        $stage = (string) ($data['stage'] ?? 'SOURCED');
        $this->assertValidStage($stage);

        $this->assertActiveMobileUnique($phone['normalized']);

        try {
            return DB::transaction(function () use ($actor, $data, $phone, $designation, $stage): Candidate {
                $candidate = Candidate::query()->create([
                    'name' => trim((string) $data['name']),
                    'mobile_raw' => $phone['raw'],
                    'mobile_normalized' => $phone['normalized'],
                    'has_missing_mobile' => $phone['has_missing_mobile'],
                    'email' => isset($data['email']) && trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null,
                    'city' => isset($data['city']) && trim((string) $data['city']) !== '' ? trim((string) $data['city']) : null,
                    'designation_id' => $designation->id,
                    'stage' => $stage,
                    'screening_summary' => isset($data['screening_summary']) && trim((string) $data['screening_summary']) !== ''
                        ? trim((string) $data['screening_summary'])
                        : null,
                    'current_ctc' => $data['current_ctc'] ?? null,
                    'expected_ctc' => $data['expected_ctc'] ?? null,
                    'notice_period_days' => $data['notice_period_days'] ?? null,
                    'is_active' => true,
                ]);

                CandidateStageHistory::query()->create([
                    'candidate_id' => $candidate->id,
                    'from_stage' => null,
                    'to_stage' => $stage,
                    'cause' => 'Candidate created',
                    'actor_user_id' => $actor->id,
                ]);

                return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateMobileException($e)) {
                throw ValidationException::withMessages([
                    'phone' => ['An active candidate with this mobile number already exists.'],
                ]);
            }
            throw $e;
        }
    }

    public function update(User $actor, Candidate $candidate, array $data): Candidate
    {
        $hasPhoneInput = array_key_exists('phone', $data) || array_key_exists('mobile_raw', $data);
        $phone = $hasPhoneInput
            ? $this->normalizeOrFail($data['phone'] ?? $data['mobile_raw'] ?? null, $data['country_code'] ?? null)
            : [
                'raw' => $candidate->mobile_raw,
                'normalized' => $candidate->mobile_normalized,
                'has_missing_mobile' => $candidate->has_missing_mobile,
            ];

        if ($candidate->is_active && $phone['normalized'] !== null) {
            $this->assertActiveMobileUnique($phone['normalized'], $candidate->id);
        }

        $designationId = $candidate->designation_id;
        if (array_key_exists('designation_id', $data) || array_key_exists('d', $data)) {
            $designationId = $this->resolveDesignation($data['designation_id'] ?? $data['d'])->id;
        }

        $oldStage = $candidate->stage;
        $newStage = array_key_exists('stage', $data) ? (string) $data['stage'] : $oldStage;
        $this->assertValidStage($newStage);

        try {
            return DB::transaction(function () use ($actor, $candidate, $data, $phone, $designationId, $oldStage, $newStage): Candidate {
                $candidate->fill([
                    'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $candidate->name,
                    'mobile_raw' => $phone['raw'],
                    'mobile_normalized' => $phone['normalized'],
                    'has_missing_mobile' => $phone['has_missing_mobile'],
                    'email' => array_key_exists('email', $data)
                        ? (trim((string) $data['email']) !== '' ? trim((string) $data['email']) : null)
                        : $candidate->email,
                    'city' => array_key_exists('city', $data)
                        ? (trim((string) $data['city']) !== '' ? trim((string) $data['city']) : null)
                        : $candidate->city,
                    'designation_id' => $designationId,
                    'stage' => $newStage,
                    'screening_summary' => array_key_exists('screening_summary', $data)
                        ? (trim((string) $data['screening_summary']) !== '' ? trim((string) $data['screening_summary']) : null)
                        : $candidate->screening_summary,
                    'current_ctc' => array_key_exists('current_ctc', $data) ? $data['current_ctc'] : $candidate->current_ctc,
                    'expected_ctc' => array_key_exists('expected_ctc', $data) ? $data['expected_ctc'] : $candidate->expected_ctc,
                    'notice_period_days' => array_key_exists('notice_period_days', $data) ? $data['notice_period_days'] : $candidate->notice_period_days,
                ]);
                $candidate->save();

                if ($oldStage !== $newStage) {
                    CandidateStageHistory::query()->create([
                        'candidate_id' => $candidate->id,
                        'from_stage' => $oldStage,
                        'to_stage' => $newStage,
                        'cause' => trim((string) ($data['stage_cause'] ?? 'Profile stage update')),
                        'actor_user_id' => $actor->id,
                    ]);
                }

                return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateMobileException($e)) {
                throw ValidationException::withMessages([
                    'phone' => ['An active candidate with this mobile number already exists.'],
                ]);
            }
            throw $e;
        }
    }

    public function changeStage(User $actor, Candidate $candidate, string $toStage, string $cause): Candidate
    {
        $this->assertValidStage($toStage);

        if ($candidate->stage === $toStage) {
            return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
        }

        return DB::transaction(function () use ($actor, $candidate, $toStage, $cause): Candidate {
            $fromStage = $candidate->stage;
            $candidate->stage = $toStage;
            $candidate->save();

            CandidateStageHistory::query()->create([
                'candidate_id' => $candidate->id,
                'from_stage' => $fromStage,
                'to_stage' => $toStage,
                'cause' => trim($cause) ?: 'Manual stage update',
                'actor_user_id' => $actor->id,
            ]);

            return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
        });
    }

    public function deactivate(Candidate $candidate, string $reason): Candidate
    {
        $candidate->is_active = false;
        $candidate->inactive_reason = trim($reason);
        $candidate->save();

        return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
    }

    public function activate(Candidate $candidate): Candidate
    {
        if ($candidate->mobile_normalized !== null) {
            $this->assertActiveMobileUnique($candidate->mobile_normalized, $candidate->id);
        }

        $candidate->is_active = true;
        $candidate->inactive_reason = null;
        $candidate->merged_into_candidate_id = null;
        $candidate->save();

        return $candidate->load(['designation', 'assignedTo', 'mergedInto', 'stageHistories.actor']);
    }

    /**
     * Merge a duplicate/source candidate into an active primary target candidate.
     *
     * @return array{source:Candidate, target:Candidate}
     */
    public function merge(User $actor, Candidate $source, Candidate $target, ?string $reason = null): array
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'target_candidate_id' => ['A candidate cannot be merged into itself.'],
            ]);
        }

        if (!$target->is_active) {
            throw ValidationException::withMessages([
                'target_candidate_id' => ['Target candidate must be active to receive a merge.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $source, $target, $reason): array {
            $mergeReason = trim((string) $reason) ?: "Merged into {$target->public_id}";

            if (!$target->email && $source->email) {
                $target->email = $source->email;
            }
            if (!$target->city && $source->city) {
                $target->city = $source->city;
            }
            if (!$target->screening_summary && $source->screening_summary) {
                $target->screening_summary = $source->screening_summary;
            }
            $target->save();

            $source->is_active = false;
            $source->merged_into_candidate_id = $target->id;
            $source->inactive_reason = $mergeReason;
            $source->save();

            CandidateStageHistory::query()->create([
                'candidate_id' => $source->id,
                'from_stage' => $source->stage,
                'to_stage' => $source->stage,
                'cause' => "Merged into {$target->public_id}",
                'actor_user_id' => $actor->id,
            ]);

            return [
                'source' => $source->load(['designation', 'assignedTo', 'mergedInto']),
                'target' => $target->load(['designation', 'assignedTo', 'mergedInto']),
            ];
        });
    }

    /**
     * @return array{raw:?string, normalized:?string, has_missing_mobile:bool, error:?string}
     */
    private function normalizeOrFail(?string $raw, ?string $countryCode): array
    {
        $result = $this->phoneService->normalize($raw, $countryCode);

        if ($result['error'] === 'MISSING_COUNTRY_CODE') {
            throw ValidationException::withMessages([
                'phone' => ['Country code is required for numbers without a + or 00 prefix (e.g. select a country code or enter +91...).'],
            ]);
        }

        if ($result['error'] === 'INVALID_PHONE_FORMAT') {
            throw ValidationException::withMessages([
                'phone' => ['Enter a valid international E.164 phone number (7 to 15 digits).'],
            ]);
        }

        return $result;
    }

    private function assertActiveMobileUnique(?string $normalized, ?int $ignoreId = null): void
    {
        if ($normalized === null) {
            return;
        }

        $exists = Candidate::query()
            ->where('is_active', true)
            ->where('mobile_normalized', $normalized)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'phone' => ["Mobile number {$normalized} already belongs to an active candidate."],
            ]);
        }
    }

    private function assertValidStage(string $stage): void
    {
        if (!array_key_exists($stage, self::STAGES)) {
            throw ValidationException::withMessages([
                'stage' => ["Invalid candidate stage '{$stage}'."],
            ]);
        }
    }

    private function isDuplicateMobileException(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'uq_candidates_active_mobile')
            || str_contains($e->getMessage(), '1062 Duplicate entry');
    }
}
