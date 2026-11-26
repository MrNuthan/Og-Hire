<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('role_capabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('capability', 64);
            $table->timestamps();

            $table->unique(['role_id', 'capability'], 'uq_role_capabilities_role_cap');
            $table->index('capability', 'idx_role_capabilities_cap');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_capabilities');
        Schema::dropIfExists('roles');
    }
};
