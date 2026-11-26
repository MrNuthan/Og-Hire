<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('original_filename', 255);
            $table->string('storage_filename', 255);
            $table->string('storage_path', 500);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size_bytes');
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at')->useCurrent();

            $table->unique(['candidate_id', 'version'], 'uq_resumes_candidate_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resumes');
    }
};
