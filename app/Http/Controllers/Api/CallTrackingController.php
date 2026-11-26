<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calls\StoreCallLogRequest;
use App\Services\CallTrackingService;
use App\Services\CandidateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CallTrackingController extends Controller
{
    public function __construct(
        private readonly CallTrackingService $service,
        private readonly CandidateService $candidateService
    ) {
    }

    public function queue(Request $request): JsonResponse
    {
        $mine = filter_var($request->query('mine', false), FILTER_VALIDATE_BOOLEAN);
        $filter = (string) $request->query('filter', '');

        return response()->json($this->service->queue($request->user(), $mine, $filter));
    }

    public function store(StoreCallLogRequest $request, string $candidate): JsonResponse
    {
        $model = $this->candidateService->findByIdentifier($candidate);
        Gate::authorize('logCall', $model);

        $result = $this->service->logCall($request->user(), $model, $request->validated());

        return response()->json($result, 201);
    }
}
