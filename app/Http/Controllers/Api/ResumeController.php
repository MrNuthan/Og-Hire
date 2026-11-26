<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resumes\UploadResumeRequest;
use App\Models\Resume;
use App\Services\CandidateService;
use App\Services\ResumeStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResumeController extends Controller
{
    public function __construct(
        private readonly ResumeStorageService $service,
        private readonly CandidateService $candidateService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->service->list($request->user(), $request->query('candidate_id'))
        );
    }

    public function store(UploadResumeRequest $request): JsonResponse
    {
        $candidate = $this->candidateService->findByIdentifier((string) $request->validated('candidate_id'));
        Gate::authorize('upload', [Resume::class, $candidate]);

        $resume = $this->service->store($request->user(), $candidate, $request->file('resume_file'));

        return response()->json($this->service->formatResume($resume), 201);
    }

    public function download(string $resume): BinaryFileResponse
    {
        $model = $this->service->findByIdentifier($resume)->loadMissing('candidate');
        Gate::authorize('download', $model);

        $path = $this->service->getDiskPath($model);

        return response()->download($path, $model->original_filename, [
            'Content-Type' => $model->mime_type,
        ]);
    }
}
