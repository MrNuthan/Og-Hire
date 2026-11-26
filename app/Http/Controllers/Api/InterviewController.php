<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Interviews\CheckClashRequest;
use App\Http\Requests\Interviews\RescheduleInterviewRequest;
use App\Http\Requests\Interviews\StoreInterviewRequest;
use App\Http\Requests\Interviews\SubmitFeedbackRequest;
use App\Models\Interview;
use App\Services\CandidateService;
use App\Services\InterviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class InterviewController extends Controller
{
    public function __construct(
        private readonly InterviewService $service,
        private readonly CandidateService $candidateService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Interview::class);

        return response()->json($this->service->list($request->user(), $request->only(['mine', 'unsent'])));
    }

    public function meta(): JsonResponse
    {
        Gate::authorize('schedule', Interview::class);

        return response()->json($this->service->meta());
    }

    public function validRounds(string $candidate): JsonResponse
    {
        Gate::authorize('schedule', Interview::class);

        $model = $this->candidateService->findByIdentifier($candidate);

        return response()->json($this->service->validRoundsForCandidate($model));
    }

    public function checkClash(CheckClashRequest $request): JsonResponse
    {
        Gate::authorize('schedule', Interview::class);

        return response()->json($this->service->checkClash(
            $request->validated('panel'),
            (string) $request->validated('scheduled_at'),
            $request->validated('exclude_id')
        ));
    }

    public function store(StoreInterviewRequest $request): JsonResponse
    {
        Gate::authorize('schedule', Interview::class);

        $candidate = $this->candidateService->findByIdentifier((string) $request->validated('candidate_id'));
        $interview = $this->service->schedule($request->user(), $candidate, $request->validated());

        return response()->json($this->service->formatInterview($interview, true), 201);
    }

    public function show(string $interview): JsonResponse
    {
        $model = $this->service->findByIdentifier($interview);
        Gate::authorize('view', $model);

        return response()->json($this->service->formatInterview($model, true));
    }

    public function reschedule(RescheduleInterviewRequest $request, string $interview): JsonResponse
    {
        Gate::authorize('schedule', Interview::class);

        $model = $this->service->findByIdentifier($interview);
        $newInterview = $this->service->reschedule($request->user(), $model, $request->validated());

        return response()->json($this->service->formatInterview($newInterview, true), 201);
    }

    public function feedback(SubmitFeedbackRequest $request, string $interview): JsonResponse
    {
        $model = $this->service->findByIdentifier($interview);
        Gate::authorize('submitFeedback', $model);

        try {
            $fb = $this->service->submitFeedback($request->user(), $model, $request->validated());
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json([
            'id' => $fb->id,
            'verdict' => $fb->verdict,
            'submitted_at' => $fb->submitted_at?->toIso8601String(),
        ], 201);
    }
}
