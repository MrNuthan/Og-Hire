<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masters\SaveCallOutcomeRequest;
use App\Http\Requests\Masters\StoreDesignationCriterionRequest;
use App\Http\Requests\Masters\StoreDesignationRequest;
use App\Http\Requests\Masters\StoreDesignationRoundRequest;
use App\Http\Requests\Masters\SyncDesignationCriteriaRequest;
use App\Http\Requests\Masters\SyncDesignationRoundsRequest;
use App\Http\Requests\Masters\UpdateDesignationCriterionRequest;
use App\Http\Requests\Masters\UpdateDesignationRequest;
use App\Http\Requests\Masters\UpdateDesignationRoundRequest;
use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Designation;
use App\Models\DesignationCriterion;
use App\Models\DesignationRound;
use App\Services\CandidateService;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class MasterDataController extends Controller
{
    public function __construct(private readonly MasterDataService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Designation::class);

        $designations = $this->service->listDesignations($request->only(['search', 'is_active', 'requires_ceo_final']));
        $outcomes = $this->service->listOutcomes($request->query('outcome_active'));
        $referencedIds = CallLog::query()->distinct()->pluck('outcome_id')->all();

        return response()->json([
            'designations' => $designations->map(fn (Designation $d) => $this->formatDesignation($d))->values(),
            'outcomes' => $outcomes->map(fn (CallOutcome $o) => $this->formatOutcome($o, in_array($o->id, $referencedIds, true)))->values(),
            'stages' => CandidateService::STAGES,
        ]);
    }

    public function listDesignations(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Designation::class);

        $designations = $this->service->listDesignations($request->only(['search', 'is_active', 'requires_ceo_final']));

        return response()->json([
            'designations' => $designations->map(fn (Designation $d) => $this->formatDesignation($d))->values(),
        ]);
    }

    public function showDesignation(string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation)->load(['criteria', 'rounds']);
        Gate::authorize('view', $model);

        return response()->json($this->formatDesignation($model));
    }

    public function storeDesignation(StoreDesignationRequest $request): JsonResponse
    {
        Gate::authorize('create', Designation::class);

        $designation = $this->service->createDesignation($request->validated());

        return response()->json($this->formatDesignation($designation), 201);
    }

    public function updateDesignation(UpdateDesignationRequest $request, string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $updated = $this->service->updateDesignation($model, $request->validated());

        return response()->json($this->formatDesignation($updated));
    }

    public function toggleDesignationActive(string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('toggleActive', $model);

        $updated = $this->service->toggleDesignationActive($model);

        return response()->json($this->formatDesignation($updated));
    }

    public function listCriteria(string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('view', $model);

        return response()->json([
            'designation_id' => $model->public_id,
            'criteria' => $model->criteria()->get()->map(fn (DesignationCriterion $c) => $this->formatCriterion($c))->values(),
        ]);
    }

    public function storeCriterion(StoreDesignationCriterionRequest $request, string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $criterion = $this->service->createCriterion($model, $request->validated());

        return response()->json($this->formatCriterion($criterion), 201);
    }

    public function updateCriterion(UpdateDesignationCriterionRequest $request, string $designation, DesignationCriterion $criterion): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $updated = $this->service->updateCriterion($model, $criterion, $request->validated());

        return response()->json($this->formatCriterion($updated));
    }

    public function toggleCriterionActive(string $designation, DesignationCriterion $criterion): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $updated = $this->service->toggleCriterionActive($model, $criterion);

        return response()->json($this->formatCriterion($updated));
    }

    public function syncCriteria(SyncDesignationCriteriaRequest $request, string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $criteria = $this->service->syncCriteria($model, $request->validated('criteria'));

        return response()->json([
            'designation_id' => $model->public_id,
            'criteria' => $criteria->map(fn (DesignationCriterion $c) => $this->formatCriterion($c))->values(),
        ]);
    }

    public function listRounds(string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('view', $model);

        return response()->json([
            'designation_id' => $model->public_id,
            'rounds' => $model->rounds()->get()->map(fn (DesignationRound $r) => $this->formatRound($r))->values(),
        ]);
    }

    public function storeRound(StoreDesignationRoundRequest $request, string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $round = $this->service->createRound($model, $request->validated());

        return response()->json($this->formatRound($round), 201);
    }

    public function updateRound(UpdateDesignationRoundRequest $request, string $designation, DesignationRound $round): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $updated = $this->service->updateRound($model, $round, $request->validated());

        return response()->json($this->formatRound($updated));
    }

    public function toggleRoundActive(string $designation, DesignationRound $round): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $updated = $this->service->toggleRoundActive($model, $round);

        return response()->json($this->formatRound($updated));
    }

    public function syncRounds(SyncDesignationRoundsRequest $request, string $designation): JsonResponse
    {
        $model = $this->service->findDesignation($designation);
        Gate::authorize('update', $model);

        $rounds = $this->service->syncRounds($model, $request->validated('rounds'));

        return response()->json([
            'designation_id' => $model->public_id,
            'rounds' => $rounds->map(fn (DesignationRound $r) => $this->formatRound($r))->values(),
        ]);
    }

    public function listOutcomes(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', CallOutcome::class);

        $outcomes = $this->service->listOutcomes($request->query('is_active'));
        $referencedIds = CallLog::query()->distinct()->pluck('outcome_id')->all();

        return response()->json([
            'outcomes' => $outcomes->map(fn (CallOutcome $o) => $this->formatOutcome($o, in_array($o->id, $referencedIds, true)))->values(),
        ]);
    }

    public function saveOutcome(SaveCallOutcomeRequest $request): JsonResponse
    {
        Gate::authorize('create', CallOutcome::class);

        try {
            $outcome = $this->service->saveOutcome($request->validated());
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json(
            $this->formatOutcome($outcome, $this->service->isOutcomeReferenced($outcome)),
            $outcome->wasRecentlyCreated ? 201 : 200
        );
    }

    public function updateOutcome(SaveCallOutcomeRequest $request, CallOutcome $outcome): JsonResponse
    {
        Gate::authorize('update', $outcome);

        try {
            $updated = $this->service->saveOutcome($request->validated(), $outcome);
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json($this->formatOutcome($updated, $this->service->isOutcomeReferenced($updated)));
    }

    public function toggleOutcomeActive(CallOutcome $outcome): JsonResponse
    {
        Gate::authorize('toggleActive', $outcome);

        $updated = $this->service->toggleOutcomeActive($outcome);

        return response()->json($this->formatOutcome($updated, $this->service->isOutcomeReferenced($updated)));
    }

    public function destroyOutcome(CallOutcome $outcome): JsonResponse
    {
        Gate::authorize('delete', $outcome);

        try {
            $this->service->deleteOutcome($outcome);
        } catch (ConflictHttpException $e) {
            return response()->json(['detail' => $e->getMessage()], 409);
        }

        return response()->json(['detail' => 'Call outcome deleted.']);
    }

    private function formatDesignation(Designation $d): array
    {
        return [
            'id' => $d->public_id,
            'numeric_id' => $d->id,
            'name' => $d->name,
            'slug' => $d->slug,
            'requires_ceo_final' => (bool) $d->requires_ceo_final,
            'interview_probe' => $d->interview_probe,
            'is_active' => (bool) $d->is_active,
            'criteria' => $d->relationLoaded('criteria')
                ? $d->criteria->map(fn (DesignationCriterion $c) => $this->formatCriterion($c))->values()
                : [],
            'rounds' => $d->relationLoaded('rounds')
                ? $d->rounds->map(fn (DesignationRound $r) => $this->formatRound($r))->values()
                : [],
        ];
    }

    private function formatCriterion(DesignationCriterion $c): array
    {
        return [
            'id' => $c->id,
            'criterion' => $c->criterion,
            'description' => $c->description,
            'weight' => (int) $c->weight,
            'sort_order' => (int) $c->sort_order,
            'is_active' => (bool) $c->is_active,
        ];
    }

    private function formatRound(DesignationRound $r): array
    {
        return [
            'id' => $r->id,
            'round_name' => $r->round_name,
            'round_order' => (int) $r->round_order,
            'is_deciding' => (bool) $r->is_deciding,
            'is_ceo_final' => (bool) $r->is_ceo_final,
            'is_active' => (bool) $r->is_active,
        ];
    }

    private function formatOutcome(CallOutcome $o, bool $isReferenced): array
    {
        return [
            'id' => $o->id,
            'code' => $o->code,
            'label' => $o->label,
            'connected' => (bool) $o->is_connected,
            'is_connected' => (bool) $o->is_connected,
            'followup' => (bool) $o->requires_followup_date,
            'requires_followup_date' => (bool) $o->requires_followup_date,
            'stage_action' => $o->stage_action,
            'is_active' => (bool) $o->is_active,
            'is_referenced' => $isReferenced,
        ];
    }
}
