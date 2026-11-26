<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\CandidateStageHistory;
use App\Models\DesignationCriterion;
use App\Models\DesignationRound;
use App\Models\FeedbackScore;
use App\Models\Interview;
use App\Models\InterviewFeedback;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class InterviewService
{
    public function findByIdentifier(string|int $identifier): Interview
    {
        return Interview::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function list(User $actor, array $filters): array
    {
        $canViewAll = $actor->hasCapability('can_view_all_candidates')
            || $actor->hasCapability('can_schedule_interviews');
        $mine = !$canViewAll || filter_var($filters['mine'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $query = Interview::query()
            ->with(['candidate.designation', 'round', 'panelMembers', 'feedbacks'])
            ->orderByDesc('scheduled_at');

        if ($mine) {
            $query->whereHas('panelMembers', fn ($q) => $q->where('users.id', $actor->id));
        }

        $results = $query->get()->map(fn (Interview $i) => $this->formatInterview($i))->values();

        return [
            'count' => $results->count(),
            'results' => $results,
        ];
    }

    public function meta(): array
    {
        $users = User::query()
            ->where('is_active', true)
            ->whereHas('role.capabilities', fn ($q) => $q->where('capability', 'can_submit_feedback'))
            ->with('role')
            ->orderBy('name')
            ->get();

        return [
            'panel_members' => $users->pluck('name')->values()->all(),
            'panel_users' => $users->map(fn (User $u) => [
                'id' => $u->public_id,
                'name' => $u->name,
                'role' => $u->role?->name,
                'is_ceo' => $u->role?->slug === 'ceo',
            ])->values()->all(),
        ];
    }

    public function validRoundsForCandidate(Candidate $candidate): array
    {
        if (!$candidate->is_active) {
            return [
                'eligible' => false,
                'ineligible_reason' => 'Candidate is inactive.',
                'rounds' => [],
            ];
        }

        if (in_array($candidate->stage, ['REJECTED', 'UNREACHABLE', 'JOINED'], true)) {
            return [
                'eligible' => false,
                'ineligible_reason' => "Candidate is in terminal stage '{$candidate->stage}'.",
                'rounds' => [],
            ];
        }

        $rounds = DesignationRound::query()
            ->where('designation_id', $candidate->designation_id)
            ->where('is_active', true)
            ->orderBy('round_order')
            ->get();

        if ($rounds->isEmpty()) {
            return [
                'eligible' => false,
                'ineligible_reason' => 'No active interview rounds configured for this designation.',
                'rounds' => [],
            ];
        }

        return [
            'eligible' => true,
            'ineligible_reason' => null,
            'rounds' => $rounds->map(fn (DesignationRound $r) => [
                'id' => $r->id,
                'code' => (string) $r->id,
                'name' => $r->round_name,
                'round_order' => $r->round_order,
                'is_deciding' => (bool) $r->is_deciding,
                'is_ceo_final' => (bool) $r->is_ceo_final,
            ])->values()->all(),
        ];
    }

    public function checkClash(array $panelRefs, string $scheduledAtIso, ?string $excludePublicId = null): array
    {
        $panelIds = $this->resolvePanelUsers($panelRefs, false)->pluck('id')->all();
        if ($panelIds === []) {
            return ['clashes' => []];
        }

        $target = Carbon::parse($scheduledAtIso)->utc();
        $from = $target->copy()->subMinutes(59);
        $to = $target->copy()->addMinutes(59);

        $overlapping = Interview::query()
            ->with(['candidate', 'panelMembers'])
            ->where('status', 'Scheduled')
            ->whereBetween('scheduled_at', [$from, $to])
            ->when($excludePublicId, fn ($q) => $q->where('public_id', '!=', $excludePublicId))
            ->whereHas('panelMembers', fn ($q) => $q->whereIn('users.id', $panelIds))
            ->get();

        $clashes = $overlapping->map(function (Interview $i) use ($panelIds): array {
            $clashingNames = $i->panelMembers
                ->whereIn('id', $panelIds)
                ->pluck('name')
                ->values()
                ->all();

            return [
                'interview_id' => $i->public_id,
                'candidate_name' => $i->candidate?->name,
                'scheduled_at' => $i->scheduled_at?->toIso8601String(),
                'panel_members' => $clashingNames,
            ];
        })->values()->all();

        return ['clashes' => $clashes];
    }

    public function schedule(User $actor, Candidate $candidate, array $data): Interview
    {
        if (!$candidate->is_active) {
            throw ValidationException::withMessages([
                'candidate_id' => ['Cannot schedule an interview for an inactive candidate.'],
            ]);
        }

        $round = $this->resolveRound($candidate, $data);
        $panelUsers = $this->resolvePanelUsers($data['panel'], true);
        $scheduledAt = Carbon::parse((string) $data['scheduled_at'])->utc();

        return DB::transaction(function () use ($actor, $candidate, $round, $panelUsers, $scheduledAt, $data): Interview {
            $interview = Interview::query()->create([
                'candidate_id' => $candidate->id,
                'designation_round_id' => $round->id,
                'scheduled_at' => $scheduledAt,
                'mode' => trim((string) $data['mode']),
                'status' => 'Scheduled',
                'created_by_user_id' => $actor->id,
            ]);

            $interview->panelMembers()->attach($panelUsers->pluck('id')->all());

            if (!in_array($candidate->stage, ['INTERVIEW', 'OFFER', 'JOINED'], true)) {
                $fromStage = $candidate->stage;
                $candidate->stage = 'INTERVIEW';
                $candidate->save();

                CandidateStageHistory::query()->create([
                    'candidate_id' => $candidate->id,
                    'from_stage' => $fromStage,
                    'to_stage' => 'INTERVIEW',
                    'cause' => "Interview {$interview->public_id} scheduled ({$round->round_name})",
                    'actor_user_id' => $actor->id,
                ]);
            }

            return $interview->load([
                'candidate.designation',
                'round',
                'panelMembers',
                'feedbacks.panelUser',
                'feedbacks.scores.criterion',
                'rescheduledFrom',
                'rescheduledTo',
            ]);
        });
    }

    public function reschedule(User $actor, Interview $interview, array $data): Interview
    {
        if (in_array($interview->status, ['Rescheduled', 'Cancelled'], true)) {
            throw ValidationException::withMessages([
                'interview' => ["Interview {$interview->public_id} is already {$interview->status} and cannot be rescheduled again."],
            ]);
        }

        $scheduledAt = Carbon::parse((string) $data['scheduled_at'])->utc();
        $panelIds = !empty($data['panel'])
            ? $this->resolvePanelUsers($data['panel'], true)->pluck('id')->all()
            : $interview->panelMembers()->pluck('users.id')->all();

        return DB::transaction(function () use ($actor, $interview, $scheduledAt, $panelIds, $data): Interview {
            $interview->status = 'Rescheduled';
            $interview->reschedule_reason = isset($data['reason']) ? trim((string) $data['reason']) : 'Rescheduled';
            $interview->save();

            $newInterview = Interview::query()->create([
                'candidate_id' => $interview->candidate_id,
                'designation_round_id' => $interview->designation_round_id,
                'scheduled_at' => $scheduledAt,
                'mode' => trim((string) ($data['mode'] ?? $interview->mode)),
                'status' => 'Scheduled',
                'rescheduled_from_id' => $interview->id,
                'reschedule_reason' => $interview->reschedule_reason,
                'created_by_user_id' => $actor->id,
            ]);

            $newInterview->panelMembers()->attach($panelIds);

            return $newInterview->load([
                'candidate.designation',
                'round',
                'panelMembers',
                'feedbacks.panelUser',
                'feedbacks.scores.criterion',
                'rescheduledFrom',
                'rescheduledTo',
            ]);
        });
    }

    public function submitFeedback(User $actor, Interview $interview, array $data): InterviewFeedback
    {
        $interview->loadMissing(['round', 'candidate']);

        if (in_array($interview->status, ['Rescheduled', 'Cancelled'], true)) {
            throw ValidationException::withMessages([
                'interview' => ['Cannot submit feedback for a rescheduled or cancelled interview.'],
            ]);
        }

        if ($interview->round?->is_ceo_final && $actor->role?->slug !== 'ceo') {
            throw new AccessDeniedHttpException('Only the CEO may submit feedback for a CEO Final Round.');
        }

        $alreadySubmitted = InterviewFeedback::query()
            ->where('interview_id', $interview->id)
            ->where('panel_user_id', $actor->id)
            ->exists();

        if ($alreadySubmitted) {
            throw new ConflictHttpException('You have already submitted feedback for this interview.');
        }

        $verdict = $this->normalizeVerdict((string) $data['verdict']);
        $criteria = DesignationCriterion::query()
            ->where('designation_id', $interview->candidate->designation_id)
            ->where('is_active', true)
            ->get();

        $scoresInput = $data['scores'] ?? [];

        return DB::transaction(function () use ($interview, $actor, $verdict, $data, $criteria, $scoresInput): InterviewFeedback {
            $feedback = InterviewFeedback::query()->create([
                'interview_id' => $interview->id,
                'panel_user_id' => $actor->id,
                'verdict' => $verdict,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                'submitted_at' => now(),
            ]);

            foreach ($scoresInput as $item) {
                $criterion = null;
                if (!empty($item['designation_criterion_id'])) {
                    $criterion = $criteria->firstWhere('id', (int) $item['designation_criterion_id']);
                } elseif (!empty($item['criterion'])) {
                    $criterion = $criteria->firstWhere('criterion', (string) $item['criterion']);
                }

                if ($criterion) {
                    FeedbackScore::query()->create([
                        'interview_feedback_id' => $feedback->id,
                        'designation_criterion_id' => $criterion->id,
                        'score' => (int) $item['score'],
                    ]);
                }
            }

            $interview->status = 'Completed';
            $interview->save();

            if ($verdict === 'REJECT' && $interview->candidate->stage !== 'REJECTED') {
                $fromStage = $interview->candidate->stage;
                $interview->candidate->stage = 'REJECTED';
                $interview->candidate->save();

                CandidateStageHistory::query()->create([
                    'candidate_id' => $interview->candidate_id,
                    'from_stage' => $fromStage,
                    'to_stage' => 'REJECTED',
                    'cause' => "Interview {$interview->public_id} rejected by {$actor->name}",
                    'actor_user_id' => $actor->id,
                ]);
            }

            return $feedback->load(['panelUser', 'scores.criterion']);
        });
    }

    public function formatInterview(Interview $i, bool $withDetails = false): array
    {
        $i->loadMissing(['candidate.designation.criteria', 'round', 'panelMembers', 'feedbacks.panelUser', 'feedbacks.scores.criterion', 'rescheduledFrom', 'rescheduledTo']);

        $payload = [
            'id' => $i->public_id,
            'cid' => $i->candidate?->public_id,
            'candidate_name' => $i->candidate?->name,
            'designation' => $i->candidate?->designation?->name,
            'round' => $i->round?->round_name,
            'round_id' => $i->designation_round_id,
            'is_deciding' => (bool) $i->round?->is_deciding,
            'is_ceo_final' => (bool) $i->round?->is_ceo_final,
            'scheduled_at' => $i->scheduled_at?->toIso8601String(),
            'mode' => $i->mode,
            'status' => $i->status,
            'panel' => $i->panelMembers->pluck('name')->values()->all(),
            'invite_sent' => true,
            'feedback_count' => $i->feedbacks->count(),
            'rescheduled_from' => $i->rescheduledFrom?->public_id,
            'rescheduled_to' => $i->rescheduledTo?->public_id,
            'interview_probe' => $i->candidate?->designation?->interview_probe,
        ];

        if ($withDetails) {
            $payload['criteria'] = $i->candidate?->designation?->criteria
                ->where('is_active', true)
                ->sortBy('sort_order')
                ->values()
                ->map(fn (DesignationCriterion $c) => [
                    'id' => $c->id,
                    'criterion' => $c->criterion,
                    'description' => $c->description,
                    'weight' => $c->weight,
                ])->all() ?? [];

            $payload['feedbacks'] = $i->feedbacks->map(fn (InterviewFeedback $fb) => [
                'id' => $fb->id,
                'panel_member' => $fb->panelUser?->name,
                'verdict' => $fb->verdict,
                'notes' => $fb->notes,
                'submitted_at' => $fb->submitted_at?->toIso8601String(),
                'scores' => $fb->scores->map(fn (FeedbackScore $s) => [
                    'criterion' => $s->criterion?->criterion,
                    'score' => $s->score,
                ])->values()->all(),
            ])->values()->all();
        }

        return $payload;
    }

    private function resolveRound(Candidate $candidate, array $data): DesignationRound
    {
        $roundId = $data['designation_round_id'] ?? $data['round_code'] ?? null;
        $roundName = $data['round_name'] ?? null;

        $round = DesignationRound::query()
            ->where('designation_id', $candidate->designation_id)
            ->where('is_active', true)
            ->where(function ($q) use ($roundId, $roundName): void {
                if ($roundId !== null && is_numeric($roundId)) {
                    $q->where('id', (int) $roundId);
                } elseif ($roundName) {
                    $q->where('round_name', (string) $roundName);
                }
            })
            ->first();

        if (!$round) {
            throw ValidationException::withMessages([
                'round_code' => ['Selected interview round is invalid or does not belong to this candidate\'s designation.'],
            ]);
        }

        return $round;
    }

    /**
     * @return Collection<int, User>
     */
    private function resolvePanelUsers(array $refs, bool $strict): Collection
    {
        $users = new Collection();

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

            if (!$user || !$user->hasCapability('can_submit_feedback')) {
                if ($strict) {
                    throw ValidationException::withMessages([
                        'panel' => ["Panel member '{$val}' is inactive or lacks can_submit_feedback capability."],
                    ]);
                }
                continue;
            }

            if (!$users->contains('id', $user->id)) {
                $users->push($user);
            }
        }

        if ($strict && $users->isEmpty()) {
            throw ValidationException::withMessages([
                'panel' => ['At least one valid panel member is required.'],
            ]);
        }

        return $users;
    }

    private function normalizeVerdict(string $verdict): string
    {
        return match (strtoupper(trim($verdict))) {
            'PASS', 'CLEARED' => 'PASS',
            'HOLD' => 'HOLD',
            'REJECT', 'REJECTED' => 'REJECT',
            default => throw ValidationException::withMessages([
                'verdict' => ["Invalid verdict '{$verdict}'. Allowed: PASS, HOLD, REJECT."],
            ]),
        };
    }
}
