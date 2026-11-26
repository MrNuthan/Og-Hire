<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('public_id', 20)->unique()->after('id');
            $table->string('username', 80)->unique()->after('public_id');
            $table->string('email', 150)->nullable()->change();
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('role_id')->index('idx_users_active');
            $table->boolean('force_password_change')->default(false)->after('is_active');
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('force_password_change');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->timestamp('last_login_at')->nullable()->after('locked_until');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropIndex('idx_users_active');
            $table->dropColumn([
                'public_id',
                'username',
                'role_id',
                'is_active',
                'force_password_change',
                'failed_login_attempts',
                'locked_until',
                'last_login_at',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
