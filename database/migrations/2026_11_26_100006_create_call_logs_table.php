<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('outcome_id')->constrained('call_outcomes')->restrictOnDelete();
            $table->unsignedSmallInteger('attempt_no');
            $table->text('remarks')->nullable();
            $table->date('next_call_date')->nullable();
            $table->foreignId('logged_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('logged_at')->useCurrent()->index('idx_call_logs_logged_at');

            $table->index(['candidate_id', 'logged_at'], 'idx_call_logs_cand');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_logs');
    }
};
