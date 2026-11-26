<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CallTrackingController;
use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\CandidateImportController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InterviewController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\OfferController;
use App\Http\Controllers\Api\ResumeController;
use App\Http\Controllers\Api\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| OG Hire Same-Origin REST API Routes (/api)
|--------------------------------------------------------------------------
| Uses Laravel session cookie authentication + CSRF protection.
*/

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
    Route::post('/password-change', [AuthController::class, 'changePassword'])->middleware('auth');
});

Route::middleware(['auth', 'password.changed'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);

    // Master Data (Phase 3) — read for authenticated users, write requires can_manage_masters
    Route::prefix('masters')->group(function (): void {
        Route::get('/', [MasterDataController::class, 'index']);
        Route::get('/designations', [MasterDataController::class, 'listDesignations']);
        Route::get('/designations/{designation}', [MasterDataController::class, 'showDesignation']);
        Route::get('/designations/{designation}/criteria', [MasterDataController::class, 'listCriteria']);
        Route::get('/designations/{designation}/rounds', [MasterDataController::class, 'listRounds']);
        Route::get('/outcomes', [MasterDataController::class, 'listOutcomes']);

        Route::middleware('capability:can_manage_masters')->group(function (): void {
            Route::post('/designations', [MasterDataController::class, 'storeDesignation']);
            Route::put('/designations/{designation}', [MasterDataController::class, 'updateDesignation']);
            Route::post('/designations/{designation}/toggle-active', [MasterDataController::class, 'toggleDesignationActive']);

            Route::post('/designations/{designation}/criteria', [MasterDataController::class, 'storeCriterion']);
            Route::put('/designations/{designation}/criteria', [MasterDataController::class, 'syncCriteria']);
            Route::put('/designations/{designation}/criteria/{criterion}', [MasterDataController::class, 'updateCriterion']);
            Route::post('/designations/{designation}/criteria/{criterion}/toggle-active', [MasterDataController::class, 'toggleCriterionActive']);

            Route::post('/designations/{designation}/rounds', [MasterDataController::class, 'storeRound']);
            Route::put('/designations/{designation}/rounds', [MasterDataController::class, 'syncRounds']);
            Route::put('/designations/{designation}/rounds/{round}', [MasterDataController::class, 'updateRound']);
            Route::post('/designations/{designation}/rounds/{round}/toggle-active', [MasterDataController::class, 'toggleRoundActive']);

            Route::post('/outcomes', [MasterDataController::class, 'saveOutcome']);
            Route::put('/outcomes/{outcome}', [MasterDataController::class, 'updateOutcome']);
            Route::post('/outcomes/{outcome}/toggle-active', [MasterDataController::class, 'toggleOutcomeActive']);
            Route::delete('/outcomes/{outcome}', [MasterDataController::class, 'destroyOutcome']);
        });
    });

    // Candidates & Bulk Import (Phases 4 & 5)
    Route::prefix('candidates')->group(function (): void {
        Route::middleware('capability:can_import_candidates')->prefix('import')->group(function (): void {
            Route::post('/dry-run', [CandidateImportController::class, 'dryRun']);
            Route::post('/confirm', [CandidateImportController::class, 'confirm']);
            Route::get('/batches', [CandidateImportController::class, 'batches']);
        });

        Route::get('/', [CandidateController::class, 'index']);
        Route::post('/', [CandidateController::class, 'store']);
        Route::get('/{candidate}', [CandidateController::class, 'show']);
        Route::put('/{candidate}', [CandidateController::class, 'update']);
        Route::post('/{candidate}/stage', [CandidateController::class, 'changeStage']);
        Route::post('/{candidate}/deactivate', [CandidateController::class, 'deactivate']);
        Route::post('/{candidate}/activate', [CandidateController::class, 'activate']);
        Route::post('/{candidate}/merge', [CandidateController::class, 'merge']);
        Route::post('/{candidate}/calls', [CallTrackingController::class, 'store'])
            ->middleware('capability:can_log_calls');
        Route::get('/{candidate}/valid-rounds', [InterviewController::class, 'validRounds'])
            ->middleware('capability:can_schedule_interviews');
        Route::get('/{candidate}/offer-eligibility', [OfferController::class, 'eligibility'])
            ->middleware('capability.any:can_propose_offer,can_view_all_candidates');
    });

    // Call Queue (Phase 7)
    Route::get('/calls/queue', [CallTrackingController::class, 'queue'])
        ->middleware('capability.any:can_log_calls,can_view_all_candidates');

    // Interviews (Phase 8)
    Route::prefix('interviews')->group(function (): void {
        Route::get('/', [InterviewController::class, 'index'])
            ->middleware('capability.any:can_schedule_interviews,can_submit_feedback,can_view_all_candidates');
        Route::get('/meta', [InterviewController::class, 'meta'])
            ->middleware('capability:can_schedule_interviews');
        Route::post('/check-clash', [InterviewController::class, 'checkClash'])
            ->middleware('capability:can_schedule_interviews');
        Route::post('/', [InterviewController::class, 'store'])
            ->middleware('capability:can_schedule_interviews');
        Route::get('/{interview}', [InterviewController::class, 'show']);
        Route::post('/{interview}/reschedule', [InterviewController::class, 'reschedule'])
            ->middleware('capability:can_schedule_interviews');
        Route::post('/{interview}/feedback', [InterviewController::class, 'feedback'])
            ->middleware('capability:can_submit_feedback');
    });

    // Offers (Phase 9)
    Route::prefix('offers')->group(function (): void {
        Route::get('/', [OfferController::class, 'index'])
            ->middleware('capability.any:can_propose_offer,can_approve_offer,can_view_all_candidates');
        Route::post('/', [OfferController::class, 'store'])
            ->middleware('capability:can_propose_offer');
        Route::post('/{offer}/decision', [OfferController::class, 'decide'])
            ->middleware('capability:can_approve_offer');
    });

    // Resumes (Phase 10)
    Route::prefix('resumes')->group(function (): void {
        Route::get('/', [ResumeController::class, 'index'])
            ->middleware('capability.any:can_upload_resume,can_view_all_candidates');
        Route::post('/', [ResumeController::class, 'store'])
            ->middleware('capability:can_upload_resume');
        Route::get('/download/{resume}', [ResumeController::class, 'download'])
            ->middleware('capability.any:can_upload_resume,can_view_all_candidates');
    });

    // Candidate Assignments (Phase 6)
    Route::middleware('capability:can_assign_candidates')->prefix('assignments')->group(function (): void {
        Route::get('/', [AssignmentController::class, 'index']);
        Route::post('/', [AssignmentController::class, 'store']);
        Route::get('/workload', [AssignmentController::class, 'workload']);
    });

    // Users, Roles & Capabilities (Phase 11)
    Route::middleware('capability:can_manage_users')->group(function (): void {
        Route::prefix('users')->group(function (): void {
            Route::get('/probe', fn () => response()->json(['ok' => true]));
            Route::get('/', [UserManagementController::class, 'index']);
            Route::post('/', [UserManagementController::class, 'store']);
            Route::get('/{user}', [UserManagementController::class, 'show']);
            Route::put('/{user}', [UserManagementController::class, 'update']);
            Route::post('/{user}/toggle-active', [UserManagementController::class, 'toggleActive']);
            Route::post('/{user}/reset-password', [UserManagementController::class, 'resetPassword']);
        });

        Route::get('/roles', [UserManagementController::class, 'roles']);
        Route::put('/roles/{role}/capabilities', [UserManagementController::class, 'updateRoleCapabilities']);
    });

    // Dashboard & Worklist (Phase 12)
    Route::get('/worklist', [DashboardController::class, 'worklist']);
    Route::middleware('capability:can_view_reports')->prefix('dashboard')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index']);
        Route::get('/export', [DashboardController::class, 'export']);
    });

    // Audit Logs (Phase 13 — read-only, immutable)
    Route::middleware('capability.any:can_manage_users,can_view_reports')->prefix('audit')->group(function (): void {
        Route::get('/', [AuditController::class, 'index']);
        Route::get('/{audit}', [AuditController::class, 'show']);
    });

    // Capability-protected verification probe (Phase 2)
    Route::get('/reports/probe', fn () => response()->json(['ok' => true]))
        ->middleware('capability.any:can_view_reports,can_manage_users');
});
