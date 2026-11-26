<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Offers\DecideOfferRequest;
use App\Http\Requests\Offers\ProposeOfferRequest;
use App\Models\Offer;
use App\Services\CandidateService;
use App\Services\OfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OfferController extends Controller
{
    public function __construct(
        private readonly OfferService $service,
        private readonly CandidateService $candidateService
    ) {
    }

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Offer::class);

        return response()->json($this->service->list());
    }

    public function eligibility(string $candidate): JsonResponse
    {
        $model = $this->candidateService->findByIdentifier($candidate);

        return response()->json($this->service->eligibility($model));
    }

    public function store(ProposeOfferRequest $request): JsonResponse
    {
        Gate::authorize('propose', Offer::class);

        $candidate = $this->candidateService->findByIdentifier((string) $request->validated('candidate_id'));
        $offer = $this->service->propose($request->user(), $candidate, $request->validated());

        return response()->json($this->service->formatOffer($offer), 201);
    }

    public function decide(DecideOfferRequest $request, string $offer): JsonResponse
    {
        $model = $this->service->findByIdentifier($offer);
        Gate::authorize('decide', $model);

        try {
            $updated = $this->service->decide(
                $request->user(),
                $model,
                (string) $request->validated('decision'),
                $request->validated('notes') ?? $request->validated('decision_notes')
            );
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json($this->service->formatOffer($updated));
    }
}
