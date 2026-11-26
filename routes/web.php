<?php

use App\Http\Controllers\Frontend\AssignmentController;
use App\Http\Controllers\Frontend\AuditController;
use App\Http\Controllers\Frontend\AuthController;
use App\Http\Controllers\Frontend\CallQueueController;
use App\Http\Controllers\Frontend\CandidateController;
use App\Http\Controllers\Frontend\DashboardController;
use App\Http\Controllers\Frontend\InterviewController;
use App\Http\Controllers\Frontend\MasterController;
use App\Http\Controllers\Frontend\OfferController;
use App\Http\Controllers\Frontend\ResumeController;
use App\Http\Controllers\Frontend\ShellController;
use App\Http\Controllers\Frontend\UserController;
use App\Http\Controllers\Frontend\WorkController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| OG Hire Web Routes (Frontend-First Phase)
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'login'])->name('auth.login');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function (): void {
    Route::get('/password/change', [AuthController::class, 'passwordChange'])->name('auth.password-change');
    Route::get('/logout-confirm', [AuthController::class, 'logoutConfirm'])->name('auth.logout-confirm');

    Route::middleware('password.changed')->group(function (): void {
        Route::get('/', [ShellController::class, 'index'])->name('foundation.index');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/work', [WorkController::class, 'index'])->name('work.index');
        Route::get('/calls/queue', [CallQueueController::class, 'index'])->name('calls.queue');
        Route::get('/interviews', [InterviewController::class, 'index'])->name('interviews.index');
        Route::get('/interviews/schedule', [InterviewController::class, 'create'])->name('interviews.create');
        Route::get('/interviews/{id}', [InterviewController::class, 'show'])
            ->where('id', 'ITV_[A-Za-z0-9_]+')
            ->name('interviews.show');

        Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
        Route::get('/candidates/create', [CandidateController::class, 'create'])->name('candidates.create');
        Route::get('/candidates/import', [CandidateController::class, 'import'])->name('candidates.import');
        Route::get('/candidates/{id}/edit', [CandidateController::class, 'edit'])
            ->where('id', 'CND_[A-Za-z0-9_]+')
            ->name('candidates.edit');
        Route::get('/candidates/{id}', [CandidateController::class, 'show'])
            ->where('id', 'CND_[A-Za-z0-9_]+')
            ->name('candidates.show');

        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/offers', [OfferController::class, 'index'])->name('offers.index');
        Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/masters', [MasterController::class, 'index'])->name('masters.index');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    });
});
