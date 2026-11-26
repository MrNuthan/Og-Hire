<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('previous_offer_id')->nullable()->constrained('offers')->nullOnDelete();
            $table->unsignedSmallInteger('proposal_version')->default(1);
            $table->decimal('proposed_ctc', 12, 2);
            $table->text('proposal_notes')->nullable();
            $table->foreignId('proposed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('proposed_at')->useCurrent();
            $table->enum('status', ['Pending MD Approval', 'Approved', 'Rejected'])->default('Pending MD Approval')->index('idx_offers_status');
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'proposal_version'], 'uq_offers_candidate_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
