<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('designation_round_id')->constrained('designation_rounds')->restrictOnDelete();
            $table->timestamp('scheduled_at')->index('idx_interviews_scheduled_at');
            $table->string('mode', 60);
            $table->enum('status', ['Scheduled', 'Completed', 'Rescheduled', 'Cancelled'])->default('Scheduled')->index('idx_interviews_status');
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('interviews')->nullOnDelete();
            $table->string('reschedule_reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['candidate_id', 'scheduled_at'], 'idx_interviews_cand');
        });

        Schema::create('interview_panel_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained('interviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['interview_id', 'user_id'], 'uq_itv_panel_member');
        });

        Schema::create('interview_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained('interviews')->cascadeOnDelete();
            $table->foreignId('panel_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('verdict', ['PASS', 'HOLD', 'REJECT']);
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->useCurrent();

            $table->unique(['interview_id', 'panel_user_id'], 'uq_itv_feedback_once');
        });

        Schema::create('feedback_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_feedback_id')->constrained('interview_feedback')->cascadeOnDelete();
            $table->foreignId('designation_criterion_id')->constrained('designation_criteria')->restrictOnDelete();
            $table->unsignedTinyInteger('score');
            $table->timestamps();

            $table->unique(['interview_feedback_id', 'designation_criterion_id'], 'uq_feedback_criterion_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_scores');
        Schema::dropIfExists('interview_feedback');
        Schema::dropIfExists('interview_panel_members');
        Schema::dropIfExists('interviews');
    }
};
