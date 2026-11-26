<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('from_stage', 40)->nullable();
            $table->string('to_stage', 40);
            $table->string('cause', 120);
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent()->index('idx_stage_history_created');

            $table->index(['candidate_id', 'created_at'], 'idx_stage_history_cand');
        });

        Schema::create('candidate_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('mode', ['individual', 'bulk', 'round_robin'])->default('individual');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['candidate_id', 'created_at'], 'idx_assignments_cand');
        });

        Schema::create('candidate_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('file_name', 255);
            $table->char('file_hash', 64);
            $table->enum('status', ['dry_run', 'committed', 'failed'])->default('dry_run');
            $table->json('summary_json');
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('candidate_import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->enum('action', ['create', 'update', 'duplicate_inactive', 'skip']);
            $table->json('raw_json');
            $table->foreignId('candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
            $table->string('error_message', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['batch_id', 'row_number'], 'idx_import_rows_batch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_import_rows');
        Schema::dropIfExists('candidate_import_batches');
        Schema::dropIfExists('candidate_assignments');
        Schema::dropIfExists('candidate_stage_histories');
    }
};
