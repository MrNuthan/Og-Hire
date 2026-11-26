<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidates\ChangeCandidateStageRequest;
use App\Http\Requests\Candidates\DeactivateCandidateRequest;
use App\Http\Requests\Candidates\MergeCandidateRequest;
use App\Http\Requests\Candidates\StoreCandidateRequest;
use App\Http\Requests\Candidates\UpdateCandidateRequest;
use App\Models\Candidate;
use App\Services\CandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CandidateController extends Controller
{
    public function __construct(private readonly CandidateService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Candidate::class);

        $data = $this->service->list($request->user(), $request->only([
            'q',
            'designation',
            'stage',
            'status',
            'missing_mobile',
            'ordering',
            'page',
            'page_size',
        ]));

        return response()->json([
            'count' => $data['count'],
            'page' => $data['page'],
            'page_size' => $data['page_size'],
            'num_pages' => $data['num_pages'],
            'results' => $data['results']->map(fn (Candidate $c) => $this->formatCandidate($c))->values(),
        ]);
    }

    public function show(string $candidate): JsonResponse
    {
        $model = $this->service->findByIdentifier($candidate)->load([
            'designation',
            'assignedTo',
            'mergedInto',
            'stageHistories.actor',
            'callLogs.outcome',
            'callLogs.loggedBy',
            'interviews.round',
            'interviews.panelMembers',
        ]);

        Gate::authorize('view', $model);

        return response()->json($this->formatCandidate($model, true));
    }

    public function store(StoreCandidateRequest $request): JsonResponse
    {
        Gate::authorize('create', Candidate::class);

        $created = $this->service->create($request->user(), $request->validated());

        return response()->json($this->formatCandidate($created, true), 201);
    }

    public function update(UpdateCandidateRequest $request, string $candidate): JsonResponse
    {
        $model = $this->service->findByIdentifier($candidate);
        Gate::authorize('update', $model);

        $updated = $this->service->update($request->user(), $model, $request->validated());

        return response()->json($this->formatCandidate($updated, true));
    }

    public function changeStage(ChangeCandidateStageRequest $request, string $candidate): JsonResponse
    {
        $model = $this->service->findByIdentifier($candidate);
        Gate::authorize('update', $model);

        $updated = $this->service->changeStage(
            $request->user(),
            $model,
            (string) $request->validated('stage'),
            (string) $request->validated('cause')
        );

        return response()->json($this->formatCandidate($updated, true));
    }

    public function deactivate(DeactivateCandidateRequest $request, string $candidate): JsonResponse
    {
        $model = $this->service->findByIdentifier($candidate);
        Gate::authorize('update', $model);

        $updated = $this->service->deactivate($model, (string) $request->validated('reason'));

        return response()->json($this->formatCandidate($updated, true));
    }

    public function activate(string $candidate): JsonResponse
    {
        $model = $this->service->findByIdentifier($candidate);
        Gate::authorize('update', $model);

        $updated = $this->service->activate($model);

        return response()->json($this->formatCandidate($updated, true));
    }

    public function merge(MergeCandidateRequest $request, string $candidate): JsonResponse
    {
        $source = $this->service->findByIdentifier($candidate);
        $target = $this->service->findByIdentifier((string) $request->validated('target_candidate_id'));

        Gate::authorize('update', $source);
        Gate::authorize('update', $target);

        $result = $this->service->merge(
            $request->user(),
            $source,
            $target,
            $request->validated('reason')
        );

        return response()->json([
            'source' => $this->formatCandidate($result['source']),
            'target' => $this->formatCandidate($result['target']),
        ]);
    }

    private function formatCandidate(Candidate $c, bool $withDetails = false): array
    {
        $payload = [
            'id' => $c->public_id,
            'numeric_id' => $c->id,
            'name' => $c->name,
            'd' => $c->designation?->public_id,
            'designation' => $c->designation?->name,
            'designation_id' => $c->designation_id,
            'stage' => $c->stage,
            'stage_label' => CandidateService::STAGES[$c->stage] ?? $c->stage,
            'phone' => $c->mobile_normalized ?? $c->mobile_raw ?? '',
            'mobile_raw' => $c->mobile_raw,
            'mobile_normalized' => $c->mobile_normalized,
            'has_missing_mobile' => (bool) $c->has_missing_mobile,
            'email' => $c->email,
            'city' => $c->city,
            'owner' => $c->assignedTo?->name,
            'owner_id' => $c->assigned_to_user_id,
            'attempts' => (int) $c->call_attempts,
            'last_called_at' => $c->last_called_at?->toIso8601String(),
            'followup' => $c->next_followup_date?->format('Y-m-d') ?? '',
            'is_active' => (bool) $c->is_active,
            'inactive_reason' => $c->inactive_reason ?? '',
            'merged_into' => $c->mergedInto?->public_id,
            'screening_summary' => $c->screening_summary,
            'current_ctc' => $c->current_ctc,
            'expected_ctc' => $c->expected_ctc,
            'notice_period_days' => $c->notice_period_days,
            'requires_ceo_final' => (bool) $c->designation?->requires_ceo_final,
            'interview_probe' => $c->designation?->interview_probe,
        ];

        if ($withDetails) {
            $payload['stage_history'] = $c->relationLoaded('stageHistories')
                ? $c->stageHistories->sortByDesc('id')->values()->map(fn ($h) => [
                    'id' => $h->id,
                    'from_stage' => $h->from_stage,
                    'to_stage' => $h->to_stage,
                    'cause' => $h->cause,
                    'by' => $h->actor?->name,
                    'at' => $h->created_at?->toIso8601String(),
                ])->all()
                : [];

            $payload['calls'] = $c->relationLoaded('callLogs')
                ? $c->callLogs->map(fn ($l) => [
                    'id' => $l->public_id,
                    'n' => $l->attempt_no,
                    'outcome' => $l->outcome?->code,
                    'outcome_label' => $l->outcome?->label,
                    'notes' => $l->remarks,
                    'next_call_date' => $l->next_call_date?->format('Y-m-d'),
                    'by' => $l->loggedBy?->name,
                    'at' => $l->logged_at?->toIso8601String(),
                ])->values()->all()
                : [];

            $payload['interviews'] = $c->relationLoaded('interviews')
                ? $c->interviews->map(fn ($i) => [
                    'id' => $i->public_id,
                    'round' => $i->round?->round_name,
                    'status' => $i->status,
                    'mode' => $i->mode,
                    'scheduled_at' => $i->scheduled_at?->toIso8601String(),
                    'panel' => $i->panelMembers->pluck('name')->values()->all(),
                ])->values()->all()
                : [];
        }

        return $payload;
    }
}
