<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidates\ConfirmImportRequest;
use App\Http\Requests\Candidates\DryRunImportRequest;
use App\Services\CandidateImportService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CandidateImportController extends Controller
{
    public function __construct(private readonly CandidateImportService $service)
    {
    }

    public function dryRun(DryRunImportRequest $request): JsonResponse
    {
        $result = $this->service->dryRun(
            $request->user(),
            $request->validated('rows'),
            (string) ($request->validated('file_name') ?? 'import.csv'),
            $request->validated('country_code')
        );

        return response()->json($result);
    }

    public function confirm(ConfirmImportRequest $request): JsonResponse
    {
        try {
            $result = $this->service->commit(
                $request->user(),
                $request->validated('batch_id'),
                $request->validated('rows') ?? [],
                $request->validated('country_code')
            );
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json($result);
    }

    public function batches(): JsonResponse
    {
        return response()->json([
            'batches' => $this->service->listBatches(),
        ]);
    }
}
