<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Designation;
use App\Models\DesignationCriterion;
use App\Models\DesignationRound;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class MasterDataService
{
    /**
     * Resolve a designation by public_id (e.g. DSG-0001) or numeric primary key.
     */
    public function findDesignation(string|int $identifier): Designation
    {
        return Designation::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    /**
     * List designations with optional search, active status, and CEO-final filters.
     *
     * @param  array{search?:?string, is_active?:mixed, requires_ceo_final?:mixed}  $filters
     * @return Collection<int, Designation>
     */
    public function listDesignations(array $filters = []): Collection
    {
        $query = Designation::query()
            ->with(['criteria', 'rounds'])
            ->orderBy('name');

        if (!empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('public_id', 'like', $term);
            });
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== 'all') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($filters['requires_ceo_final']) && $filters['requires_ceo_final'] !== '' && $filters['requires_ceo_final'] !== 'all') {
            $query->where('requires_ceo_final', filter_var($filters['requires_ceo_final'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->get();
    }

    /**
     * List call outcomes ordered by id, with optional active filter.
     *
     * @return Collection<int, CallOutcome>
     */
    public function listOutcomes(?string $isActive = null): Collection
    {
        $query = CallOutcome::query()->orderBy('id');

        if ($isActive !== null && $isActive !== '' && $isActive !== 'all') {
            $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        return $query->get();
    }

    public function createDesignation(array $data): Designation
    {
        $name = trim((string) $data['name']);
        $slug = !empty($data['slug'])
            ? Str::slug((string) $data['slug'])
            : Str::slug(preg_replace('/([a-z])([A-Z])/', '$1-$2', $name));

        $this->assertUniqueDesignation($name, $slug);

        return Designation::query()->create([
            'name' => $name,
            'slug' => $slug,
            'requires_ceo_final' => (bool) ($data['requires_ceo_final'] ?? false),
            'interview_probe' => isset($data['interview_probe']) ? trim((string) $data['interview_probe']) ?: null : null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ])->load(['criteria', 'rounds']);
    }

    public function updateDesignation(Designation $designation, array $data): Designation
    {
        $name = array_key_exists('name', $data) ? trim((string) $data['name']) : $designation->name;
        $slug = array_key_exists('slug', $data) && $data['slug'] !== null && $data['slug'] !== ''
            ? Str::slug((string) $data['slug'])
            : ($name !== $designation->name
                ? Str::slug(preg_replace('/([a-z])([A-Z])/', '$1-$2', $name))
                : $designation->slug);

        $this->assertUniqueDesignation($name, $slug, $designation->id);

        $designation->fill([
            'name' => $name,
            'slug' => $slug,
            'requires_ceo_final' => array_key_exists('requires_ceo_final', $data)
                ? (bool) $data['requires_ceo_final']
                : $designation->requires_ceo_final,
            'interview_probe' => array_key_exists('interview_probe', $data)
                ? (trim((string) $data['interview_probe']) ?: null)
                : $designation->interview_probe,
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $designation->is_active,
        ]);
        $designation->save();

        return $designation->load(['criteria', 'rounds']);
    }

    public function toggleDesignationActive(Designation $designation): Designation
    {
        $designation->is_active = !$designation->is_active;
        $designation->save();

        return $designation->load(['criteria', 'rounds']);
    }

    public function createCriterion(Designation $designation, array $data): DesignationCriterion
    {
        return DesignationCriterion::query()->create([
            'designation_id' => $designation->id,
            'criterion' => trim((string) $data['criterion']),
            'description' => isset($data['description']) ? (trim((string) $data['description']) ?: null) : null,
            'weight' => (int) ($data['weight'] ?? 1),
            'sort_order' => (int) ($data['sort_order'] ?? (($designation->criteria()->max('sort_order') ?? 0) + 1)),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);
    }

    public function updateCriterion(Designation $designation, DesignationCriterion $criterion, array $data): DesignationCriterion
    {
        $this->assertCriterionBelongsTo($designation, $criterion);

        $criterion->fill([
            'criterion' => array_key_exists('criterion', $data) ? trim((string) $data['criterion']) : $criterion->criterion,
            'description' => array_key_exists('description', $data)
                ? (trim((string) $data['description']) ?: null)
                : $criterion->description,
            'weight' => array_key_exists('weight', $data) ? (int) $data['weight'] : $criterion->weight,
            'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : $criterion->sort_order,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $criterion->is_active,
        ]);
        $criterion->save();

        return $criterion;
    }

    public function toggleCriterionActive(Designation $designation, DesignationCriterion $criterion): DesignationCriterion
    {
        $this->assertCriterionBelongsTo($designation, $criterion);

        $criterion->is_active = !$criterion->is_active;
        $criterion->save();

        return $criterion;
    }

    /**
     * Bulk sync criteria for a designation without deleting referenced history unnecessarily.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, DesignationCriterion>
     */
    public function syncCriteria(Designation $designation, array $items): Collection
    {
        return DB::transaction(function () use ($designation, $items): Collection {
            $keptIds = [];

            foreach ($items as $idx => $item) {
                $payload = [
                    'designation_id' => $designation->id,
                    'criterion' => trim((string) $item['criterion']),
                    'description' => isset($item['description']) ? (trim((string) $item['description']) ?: null) : null,
                    'weight' => (int) ($item['weight'] ?? 1),
                    'sort_order' => (int) ($item['sort_order'] ?? ($idx + 1)),
                    'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
                ];

                if (!empty($item['id'])) {
                    $existing = DesignationCriterion::query()
                        ->where('designation_id', $designation->id)
                        ->where('id', (int) $item['id'])
                        ->firstOrFail();
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                } else {
                    $created = DesignationCriterion::query()->create($payload);
                    $keptIds[] = $created->id;
                }
            }

            // Deactivate omitted criteria rather than hard-deleting historical scorecard references
            $designation->criteria()
                ->whereNotIn('id', $keptIds ?: [0])
                ->update(['is_active' => false]);

            return $designation->criteria()->get();
        });
    }

    public function createRound(Designation $designation, array $data): DesignationRound
    {
        $roundOrder = (int) $data['round_order'];
        $isDeciding = (bool) ($data['is_deciding'] ?? false);
        $isCeoFinal = (bool) ($data['is_ceo_final'] ?? false);
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        $this->assertRoundConstraints($designation, $roundOrder, $isDeciding, $isCeoFinal, $isActive);

        return DesignationRound::query()->create([
            'designation_id' => $designation->id,
            'round_name' => trim((string) $data['round_name']),
            'round_order' => $roundOrder,
            'is_deciding' => $isDeciding,
            'is_ceo_final' => $isCeoFinal,
            'is_active' => $isActive,
        ]);
    }

    public function updateRound(Designation $designation, DesignationRound $round, array $data): DesignationRound
    {
        $this->assertRoundBelongsTo($designation, $round);

        $roundOrder = array_key_exists('round_order', $data) ? (int) $data['round_order'] : $round->round_order;
        $isDeciding = array_key_exists('is_deciding', $data) ? (bool) $data['is_deciding'] : $round->is_deciding;
        $isCeoFinal = array_key_exists('is_ceo_final', $data) ? (bool) $data['is_ceo_final'] : $round->is_ceo_final;
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $round->is_active;

        $this->assertRoundConstraints($designation, $roundOrder, $isDeciding, $isCeoFinal, $isActive, $round->id);

        $round->fill([
            'round_name' => array_key_exists('round_name', $data) ? trim((string) $data['round_name']) : $round->round_name,
            'round_order' => $roundOrder,
            'is_deciding' => $isDeciding,
            'is_ceo_final' => $isCeoFinal,
            'is_active' => $isActive,
        ]);
        $round->save();

        return $round;
    }

    public function toggleRoundActive(Designation $designation, DesignationRound $round): DesignationRound
    {
        $this->assertRoundBelongsTo($designation, $round);

        $nextActive = !$round->is_active;
        if ($nextActive) {
            $this->assertRoundConstraints(
                $designation,
                $round->round_order,
                $round->is_deciding,
                $round->is_ceo_final,
                true,
                $round->id
            );
        }

        $round->is_active = $nextActive;
        $round->save();

        return $round;
    }

    /**
     * Bulk sync rounds for a designation.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, DesignationRound>
     */
    public function syncRounds(Designation $designation, array $items): Collection
    {
        $orders = [];
        $activeDecidingCount = 0;

        foreach ($items as $item) {
            $order = (int) $item['round_order'];
            if (in_array($order, $orders, true)) {
                throw ValidationException::withMessages([
                    'rounds' => ["Duplicate round_order {$order} within designation."],
                ]);
            }
            $orders[] = $order;

            $isActive = array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true;
            if ($isActive && !empty($item['is_deciding'])) {
                $activeDecidingCount++;
            }
        }

        if ($activeDecidingCount > 1) {
            throw ValidationException::withMessages([
                'rounds' => ['A designation may have at most one active deciding round.'],
            ]);
        }

        return DB::transaction(function () use ($designation, $items): Collection {
            $keptIds = [];

            foreach ($items as $item) {
                $payload = [
                    'designation_id' => $designation->id,
                    'round_name' => trim((string) $item['round_name']),
                    'round_order' => (int) $item['round_order'],
                    'is_deciding' => (bool) ($item['is_deciding'] ?? false),
                    'is_ceo_final' => (bool) ($item['is_ceo_final'] ?? false),
                    'is_active' => array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true,
                ];

                if (!empty($item['id'])) {
                    $existing = DesignationRound::query()
                        ->where('designation_id', $designation->id)
                        ->where('id', (int) $item['id'])
                        ->firstOrFail();
                    $existing->update($payload);
                    $keptIds[] = $existing->id;
                } else {
                    $created = DesignationRound::query()->create($payload);
                    $keptIds[] = $created->id;
                }
            }

            $designation->rounds()
                ->whereNotIn('id', $keptIds ?: [0])
                ->update(['is_active' => false]);

            return $designation->rounds()->get();
        });
    }

    /**
     * Create or update a call outcome, protecting behaviour flags when referenced by call logs.
     */
    public function saveOutcome(array $data, ?CallOutcome $existing = null): CallOutcome
    {
        $code = strtoupper(trim((string) ($data['code'] ?? $existing?->code ?? '')));

        if (!$existing && !empty($data['id'])) {
            $existing = CallOutcome::query()->findOrFail((int) $data['id']);
        } elseif (!$existing && $code !== '') {
            $existing = CallOutcome::query()->where('code', $code)->first();
        }

        $isConnected = (bool) ($data['is_connected'] ?? $data['connected'] ?? $existing?->is_connected ?? false);
        $requiresFollowup = (bool) ($data['requires_followup_date'] ?? $data['followup'] ?? $existing?->requires_followup_date ?? false);
        $stageAction = (string) ($data['stage_action'] ?? $existing?->stage_action ?? 'hold');
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : ($existing?->is_active ?? true);

        if ($existing) {
            if ($this->isOutcomeReferenced($existing)) {
                $codeChanged = $code !== '' && $code !== $existing->code;
                $behaviourChanged = $isConnected !== (bool) $existing->is_connected
                    || $requiresFollowup !== (bool) $existing->requires_followup_date
                    || $stageAction !== (string) $existing->stage_action;

                if ($codeChanged || $behaviourChanged) {
                    throw new ConflictHttpException(
                        'Cannot modify code or stage-action behaviour of a call outcome already referenced by call logs.'
                    );
                }
            } elseif ($code !== '' && $code !== $existing->code) {
                $duplicate = CallOutcome::query()->where('code', $code)->where('id', '!=', $existing->id)->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['code' => ['This call outcome code already exists.']]);
                }
            }

            $existing->fill([
                'code' => $code !== '' ? $code : $existing->code,
                'label' => trim((string) ($data['label'] ?? $existing->label)),
                'is_connected' => $isConnected,
                'requires_followup_date' => $requiresFollowup,
                'stage_action' => $stageAction,
                'is_active' => $isActive,
            ]);
            $existing->save();

            return $existing;
        }

        return CallOutcome::query()->create([
            'code' => $code,
            'label' => trim((string) $data['label']),
            'is_connected' => $isConnected,
            'requires_followup_date' => $requiresFollowup,
            'stage_action' => $stageAction,
            'is_active' => $isActive,
        ]);
    }

    public function toggleOutcomeActive(CallOutcome $outcome): CallOutcome
    {
        $outcome->is_active = !$outcome->is_active;
        $outcome->save();

        return $outcome;
    }

    public function deleteOutcome(CallOutcome $outcome): void
    {
        if ($this->isOutcomeReferenced($outcome)) {
            throw new ConflictHttpException(
                'Cannot delete a call outcome that is already referenced by call logs. Deactivate it instead.'
            );
        }

        $outcome->delete();
    }

    public function isOutcomeReferenced(CallOutcome $outcome): bool
    {
        return CallLog::query()->where('outcome_id', $outcome->id)->exists();
    }

    private function assertUniqueDesignation(string $name, string $slug, ?int $ignoreId = null): void
    {
        $nameExists = Designation::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'name' => ['A designation with this name already exists.'],
            ]);
        }

        $slugExists = Designation::query()
            ->whereRaw('LOWER(slug) = ?', [mb_strtolower($slug)])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($slugExists) {
            throw ValidationException::withMessages([
                'slug' => ['A designation with this slug already exists.'],
            ]);
        }
    }

    private function assertCriterionBelongsTo(Designation $designation, DesignationCriterion $criterion): void
    {
        if ((int) $criterion->designation_id !== (int) $designation->id) {
            abort(404, 'Criterion does not belong to this designation.');
        }
    }

    private function assertRoundBelongsTo(Designation $designation, DesignationRound $round): void
    {
        if ((int) $round->designation_id !== (int) $designation->id) {
            abort(404, 'Round does not belong to this designation.');
        }
    }

    private function assertRoundConstraints(
        Designation $designation,
        int $roundOrder,
        bool $isDeciding,
        bool $isCeoFinal,
        bool $isActive,
        ?int $ignoreId = null
    ): void {
        $duplicateOrder = DesignationRound::query()
            ->where('designation_id', $designation->id)
            ->where('round_order', $roundOrder)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicateOrder) {
            throw ValidationException::withMessages([
                'round_order' => ["Round order {$roundOrder} already exists for this designation."],
            ]);
        }

        if ($isActive && $isDeciding) {
            $decidingExists = DesignationRound::query()
                ->where('designation_id', $designation->id)
                ->where('is_active', true)
                ->where('is_deciding', true)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($decidingExists) {
                throw ValidationException::withMessages([
                    'is_deciding' => ['This designation already has an active deciding round.'],
                ]);
            }
        }

        if ($isActive && $isCeoFinal) {
            $ceoFinalExists = DesignationRound::query()
                ->where('designation_id', $designation->id)
                ->where('is_active', true)
                ->where('is_ceo_final', true)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($ceoFinalExists) {
                throw ValidationException::withMessages([
                    'is_ceo_final' => ['This designation already has an active CEO final round.'],
                ]);
            }
        }
    }
}
