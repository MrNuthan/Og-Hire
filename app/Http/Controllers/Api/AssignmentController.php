<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidates\AssignCandidatesRequest;
use App\Services\AssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->service->overview($request->query('designation'))
        );
    }

    public function store(AssignCandidatesRequest $request): JsonResponse
    {
        $result = $this->service->assign(
            $request->user(),
            $request->validated('candidate_ids'),
            $request->validated('callers'),
            (string) $request->validated('mode'),
            $request->validated('reason')
        );

        return response()->json($result);
    }

    public function workload(): JsonResponse
    {
        return response()->json([
            'workload' => $this->service->workload(),
        ]);
    }
}
