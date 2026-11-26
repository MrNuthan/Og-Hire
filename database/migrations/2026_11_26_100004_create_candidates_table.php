<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('public_id', 20)->unique();
            $table->string('name', 160);
            $table->string('mobile_raw', 32)->nullable();
            $table->string('mobile_normalized', 24)->nullable()->index('idx_candidates_mobile_norm');
            $table->boolean('has_missing_mobile')->default(false)->index('idx_candidates_missing_mobile');
            $table->string('email', 150)->nullable();
            $table->string('city', 100)->nullable();
            $table->foreignId('designation_id')->constrained('designations')->restrictOnDelete();
            $table->string('stage', 40)->default('SOURCED')->index('idx_candidates_stage');
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('screening_summary')->nullable();
            $table->decimal('current_ctc', 12, 2)->nullable();
            $table->decimal('expected_ctc', 12, 2)->nullable();
            $table->unsignedSmallInteger('notice_period_days')->nullable();
            $table->unsignedSmallInteger('call_attempts')->default(0);
            $table->timestamp('last_called_at')->nullable()->index('idx_candidates_last_called');
            $table->date('next_followup_date')->nullable()->index('idx_candidates_next_followup');
            $table->boolean('is_active')->default(true)->index('idx_candidates_active');
            $table->string('inactive_reason', 255)->nullable();
            $table->foreignId('merged_into_candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
            $table->timestamps();

            $table->index(['assigned_to_user_id', 'stage'], 'idx_candidates_owner_stage');
        });

        // MySQL 8.x STORED generated column enforcing active normalized mobile uniqueness
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE candidates
                 ADD COLUMN active_mobile_key VARCHAR(24)
                 GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN mobile_normalized ELSE NULL END) STORED AFTER mobile_normalized,
                 ADD UNIQUE KEY uq_candidates_active_mobile (active_mobile_key)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
