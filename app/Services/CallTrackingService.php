<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Candidate;
use App\Models\CandidateStageHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CallTrackingService
{
    public function queue(User $actor, bool $mine = false, string $filter = ''): array
    {
        $canViewAll = $actor->hasCapability('can_view_all_candidates');
        $effectiveMine = !$canViewAll || $mine;
        $today = now()->toDateString();

        $missingQuery = Candidate::query()
            ->where('is_active', true)
            ->where('has_missing_mobile', true)
            ->whereNotIn('stage', ['JOINED', 'REJECTED', 'UNREACHABLE']);

        if ($effectiveMine) {
            $missingQuery->where('assigned_to_user_id', $actor->id);
        }
        $excludedMissingMobile = $missingQuery->count();

        $query = Candidate::query()
            ->with(['designation', 'assignedTo'])
            ->where('is_active', true)
            ->where('has_missing_mobile', false)
            ->whereNotNull('mobile_normalized')
            ->whereNotIn('stage', ['JOINED', 'REJECTED', 'UNREACHABLE']);

        if ($effectiveMine) {
            $query->where('assigned_to_user_id', $actor->id);
        }

        if ($filter === 'due') {
            $query->whereNotNull('next_followup_date')
                ->whereDate('next_followup_date', '<=', $today);
        }

        // Strict CAL-6 priority:
        // 0 = overdue/due callbacks, 1 = never called, 2 = oldest contacted
        $query->orderByRaw(
            'CASE WHEN next_followup_date IS NOT NULL AND next_followup_date <= ? THEN 0 WHEN call_attempts = 0 THEN 1 ELSE 2 END ASC',
            [$today]
        )
            ->orderBy('next_followup_date', 'asc')
            ->orderBy('last_called_at', 'asc')
            ->orderBy('id', 'asc');

        $results = $query->get()->map(fn (Candidate $c) => [
            'id' => $c->public_id,
            'name' => $c->name,
            'designation' => $c->designation?->name,
            'd' => $c->designation?->public_id,
            'stage' => $c->stage,
            'phone' => $c->mobile_normalized ?? $c->mobile_raw ?? '',
            'attempts' => (int) $c->call_attempts,
            'last_called_at' => $c->last_called_at?->toIso8601String(),
            'followup' => $c->next_followup_date?->format('Y-m-d') ?? '',
            'owner' => $c->assignedTo?->name,
            'screening_summary' => $c->screening_summary ?? '',
        ])->values();

        return [
            'count' => $results->count(),
            'excluded_missing_mobile' => $excludedMissingMobile,
            'results' => $results,
        ];
    }

    public function logCall(User $actor, Candidate $candidate, array $data): array
    {
        if (!$candidate->is_active) {
            throw ValidationException::withMessages([
                'candidate' => ['Cannot log a call for an inactive candidate.'],
            ]);
        }

        if ($candidate->has_missing_mobile || !$candidate->mobile_normalized) {
            throw ValidationException::withMessages([
                'candidate' => ['Cannot log a call for a candidate without a valid mobile number.'],
            ]);
        }

        $outcomeCode = strtoupper(trim((string) $data['outcome']));
        $outcome = CallOutcome::query()
            ->where('code', $outcomeCode)
            ->where('is_active', true)
            ->first();

        if (!$outcome) {
            throw ValidationException::withMessages([
                'outcome' => ['Selected call outcome is invalid or inactive.'],
            ]);
        }

        $nextCallDate = !empty($data['next_call_date']) ? (string) $data['next_call_date'] : null;
        if ($outcome->requires_followup_date && !$nextCallDate) {
            throw ValidationException::withMessages([
                'next_call_date' => ['Next-call date is required for this call outcome.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $candidate, $outcome, $data, $nextCallDate): array {
            $locked = Candidate::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

            $attemptNo = $locked->call_attempts + 1;
            $remarks = isset($data['notes']) ? trim((string) $data['notes']) : ($data['remarks'] ?? null);

            $callLog = CallLog::query()->create([
                'candidate_id' => $locked->id,
                'outcome_id' => $outcome->id,
                'attempt_no' => $attemptNo,
                'remarks' => $remarks !== '' ? $remarks : null,
                'next_call_date' => $nextCallDate,
                'logged_by_user_id' => $actor->id,
                'logged_at' => now(),
            ]);

            $oldStage = $locked->stage;
            $newStage = match ($outcome->stage_action) {
                'advance' => in_array($oldStage, ['SOURCED', 'SCREENED'], true) ? 'CALL_DONE' : $oldStage,
                'reject' => 'REJECTED',
                'unreachable' => 'UNREACHABLE',
                default => $oldStage,
            };

            $locked->call_attempts = $attemptNo;
            $locked->last_called_at = $callLog->logged_at;
            $locked->next_followup_date = $nextCallDate;
            $locked->stage = $newStage;

            if (isset($data['current_ctc']) && $data['current_ctc'] !== '' && $data['current_ctc'] !== null) {
                $locked->current_ctc = $data['current_ctc'];
            }
            if (isset($data['expected_ctc']) && $data['expected_ctc'] !== '' && $data['expected_ctc'] !== null) {
                $locked->expected_ctc = $data['expected_ctc'];
            }
            if (isset($data['notice_period_days']) && $data['notice_period_days'] !== '' && $data['notice_period_days'] !== null) {
                $locked->notice_period_days = (int) $data['notice_period_days'];
            }
            if (!empty($data['current_city'])) {
                $locked->city = trim((string) $data['current_city']);
            }
            $locked->save();

            if ($oldStage !== $newStage) {
                CandidateStageHistory::query()->create([
                    'candidate_id' => $locked->id,
                    'from_stage' => $oldStage,
                    'to_stage' => $newStage,
                    'cause' => "Call #{$attemptNo}: {$outcome->label}",
                    'actor_user_id' => $actor->id,
                ]);
            }

            return [
                'id' => $callLog->public_id,
                'attempt_no' => $attemptNo,
                'outcome' => $outcome->code,
                'outcome_label' => $outcome->label,
                'stage' => $newStage,
                'stage_label' => CandidateService::STAGES[$newStage] ?? $newStage,
                'next_call_date' => $nextCallDate,
            ];
        });
    }
}
