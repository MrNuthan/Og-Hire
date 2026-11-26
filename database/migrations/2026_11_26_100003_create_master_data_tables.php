<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->boolean('requires_ceo_final')->default(false);
            $table->text('interview_probe')->nullable();
            $table->boolean('is_active')->default(true)->index('idx_designations_active');
            $table->timestamps();
        });

        Schema::create('designation_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('designation_id')->constrained('designations')->cascadeOnDelete();
            $table->string('criterion', 160);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('weight')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['designation_id', 'sort_order'], 'idx_des_criteria_order');
        });

        Schema::create('designation_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('designation_id')->constrained('designations')->cascadeOnDelete();
            $table->string('round_name', 120);
            $table->unsignedTinyInteger('round_order');
            $table->boolean('is_deciding')->default(false);
            $table->boolean('is_ceo_final')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['designation_id', 'round_order'], 'uq_des_rounds_order');
        });

        Schema::create('call_outcomes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('label', 120);
            $table->boolean('is_connected')->default(false);
            $table->boolean('requires_followup_date')->default(false);
            $table->enum('stage_action', ['none', 'advance', 'hold', 'reject', 'callback', 'unreachable'])->default('hold');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_outcomes');
        Schema::dropIfExists('designation_rounds');
        Schema::dropIfExists('designation_criteria');
        Schema::dropIfExists('designations');
    }
};
