<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CandidateAssignment;
use App\Models\Designation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function overview(?string $designationFilter = null): array
    {
        $unassignedBase = Candidate::query()
            ->where('is_active', true)
            ->whereNull('assigned_to_user_id');

        $unassignedTotal = (clone $unassignedBase)->count();

        $byDesignation = Designation::query()
            ->select('designations.id', 'designations.public_id', 'designations.name')
            ->selectRaw('COUNT(candidates.id) as unassigned_count')
            ->join('candidates', function ($join): void {
                $join->on('candidates.designation_id', '=', 'designations.id')
                    ->where('candidates.is_active', '=', true)
                    ->whereNull('candidates.assigned_to_user_id');
            })
            ->groupBy('designations.id', 'designations.public_id', 'designations.name')
            ->orderBy('designations.name')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->public_id,
                'name' => $d->name,
                'count' => (int) $d->unassigned_count,
            ])
            ->values()
            ->all();

        $poolQuery = (clone $unassignedBase)
            ->with('designation')
            ->orderBy('id');

        if ($designationFilter !== null && $designationFilter !== '') {
            $poolQuery->whereHas('designation', function ($q) use ($designationFilter): void {
                $q->where('public_id', $designationFilter)
                    ->orWhere('slug', $designationFilter)
                    ->when(is_numeric($designationFilter), fn ($q2) => $q2->orWhere('id', (int) $designationFilter));
            });
        }

        $pool = $poolQuery->get()->map(fn (Candidate $c) => [
            'id' => $c->public_id,
            'name' => $c->name,
            'designation' => $c->designation?->name,
            'd' => $c->designation?->public_id,
            'phone' => $c->mobile_normalized ?? $c->mobile_raw ?? '',
        ])->values()->all();

        $callers = $this->eligibleCallers();
        $workload = $this->workload($callers);

        $reassignments = CandidateAssignment::query()
            ->with(['candidate', 'fromUser', 'toUser', 'assignedBy'])
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (CandidateAssignment $a) => [
                'id' => $a->id,
                'candidate_id' => $a->candidate?->public_id,
                'candidate_name' => $a->candidate?->name,
                'from_owner' => $a->fromUser?->name ?? 'Unassigned',
                'to_owner' => $a->toUser?->name,
                'by' => $a->assignedBy?->name,
                'mode' => $a->mode,
                'reason' => $a->reason,
                'at' => $a->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'unassigned_total' => $unassignedTotal,
            'by_designation' => $byDesignation,
            'callers' => $callers->map(fn (User $u) => [
                'id' => $u->public_id,
                'numeric_id' => $u->id,
                'name' => $u->name,
                'role' => $u->role?->name,
            ])->values()->all(),
            'workload' => $workload,
            'pool' => $pool,
            'reassignments' => $reassignments,
        ];
    }

    /**
     * @return Collection<int, User>
     */
    public function eligibleCallers(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('role.capabilities', fn ($q) => $q->where('capability', 'can_log_calls'))
            ->with('role')
            ->orderBy('name')
            ->get();
    }

    public function workload(?Collection $callers = null): array
    {
        $callers ??= $this->eligibleCallers();
        $callerIds = $callers->pluck('id')->all();

        if ($callerIds === []) {
            return [];
        }

        $counts = Candidate::query()
            ->select('assigned_to_user_id')
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN stage NOT IN ('JOINED', 'REJECTED', 'UNREACHABLE') THEN 1 ELSE 0 END) as open_count")
            ->where('is_active', true)
            ->whereIn('assigned_to_user_id', $callerIds)
            ->groupBy('assigned_to_user_id')
            ->get()
            ->keyBy('assigned_to_user_id');

        return $callers->map(function (User $u) use ($counts): array {
            $row = $counts->get($u->id);

            return [
                'id' => $u->public_id,
                'name' => $u->name,
                'role' => $u->role?->name,
                'open_count' => (int) ($row?->open_count ?? 0),
                'total_count' => (int) ($row?->total_count ?? 0),
            ];
        })->values()->all();
    }

    public function assign(User $actor, array $candidateRefs, array $callerRefs, string $mode = 'individual', ?string $reason = null): array
    {
        $candidates = $this->resolveCandidates($candidateRefs);
        $callers = $this->resolveCallers($callerRefs);

        if ($candidates->isEmpty()) {
            throw ValidationException::withMessages([
                'candidate_ids' => ['Select at least one active candidate to assign.'],
            ]);
        }

        if ($callers->isEmpty()) {
            throw ValidationException::withMessages([
                'callers' => ['Select at least one active caller with call-logging capability.'],
            ]);
        }

        $effectiveMode = in_array($mode, ['individual', 'bulk', 'round_robin'], true) ? $mode : 'individual';
        $callerCount = $callers->count();

        return DB::transaction(function () use ($actor, $candidates, $callers, $callerCount, $effectiveMode, $reason): array {
            $assignments = [];

            foreach ($candidates->values() as $idx => $candidate) {
                $targetCaller = $effectiveMode === 'round_robin'
                    ? $callers[$idx % $callerCount]
                    : $callers[0];

                $fromUserId = $candidate->assigned_to_user_id;
                $candidate->assigned_to_user_id = $targetCaller->id;
                $candidate->save();

                $record = CandidateAssignment::query()->create([
                    'candidate_id' => $candidate->id,
                    'from_user_id' => $fromUserId,
                    'to_user_id' => $targetCaller->id,
                    'assigned_by_user_id' => $actor->id,
                    'mode' => $effectiveMode,
                    'reason' => $reason ? trim($reason) : null,
                ]);

                $assignments[] = [
                    'id' => $record->id,
                    'candidate_id' => $candidate->public_id,
                    'to_user_id' => $targetCaller->public_id,
                    'to_owner' => $targetCaller->name,
                    'mode' => $effectiveMode,
                ];
            }

            return [
                'assigned' => count($assignments),
                'mode' => $effectiveMode,
                'callers' => $callers->pluck('name')->values()->all(),
                'assignments' => $assignments,
            ];
        });
    }

    /**
     * @return Collection<int, Candidate>
     */
    private function resolveCandidates(array $refs): Collection
    {
        $clean = array_values(array_filter(array_map('strval', $refs)));
        if ($clean === []) {
            return new Collection();
        }

        $numericIds = array_values(array_map('intval', array_filter($clean, 'is_numeric')));

        $candidates = Candidate::query()
            ->where('is_active', true)
            ->where(function ($q) use ($clean, $numericIds): void {
                $q->whereIn('public_id', $clean)
                    ->when($numericIds !== [], fn ($q2) => $q2->orWhereIn('id', $numericIds));
            })
            ->orderBy('id')
            ->get();

        if ($candidates->count() !== count(array_unique($clean))) {
            throw ValidationException::withMessages([
                'candidate_ids' => ['One or more selected candidates were not found or are inactive.'],
            ]);
        }

        return $candidates;
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveCallers(array $refs): Collection
    {
        $resolved = new Collection();

        foreach ($refs as $ref) {
            $val = trim((string) $ref);
            if ($val === '') {
                continue;
            }

            $user = User::query()
                ->where('is_active', true)
                ->where(function ($q) use ($val): void {
                    $q->where('public_id', $val)
                        ->orWhere('username', $val)
                        ->orWhere('name', $val)
                        ->when(is_numeric($val), fn ($q2) => $q2->orWhere('id', (int) $val));
                })
                ->first();

            if (!$user || !$user->hasCapability('can_log_calls')) {
                throw ValidationException::withMessages([
                    'callers' => ["User '{$val}' is inactive or lacks can_log_calls capability."],
                ]);
            }

            if (!$resolved->contains('id', $user->id)) {
                $resolved->push($user);
            }
        }

        return $resolved;
    }
}
