<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 20)->unique();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index('idx_audit_action');
            $table->string('object_type', 60)->index('idx_audit_obj_type');
            $table->string('object_id', 40)->index('idx_audit_obj_id');
            $table->json('before_json')->nullable();
            $table->json('after_json')->nullable();
            $table->timestamp('created_at')->useCurrent()->index('idx_audit_created');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::unprepared(
                "CREATE TRIGGER trg_audit_logs_no_update BEFORE UPDATE ON audit_logs
                 FOR EACH ROW BEGIN
                     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs records are immutable';
                 END;"
            );
            DB::unprepared(
                "CREATE TRIGGER trg_audit_logs_no_delete BEFORE DELETE ON audit_logs
                 FOR EACH ROW BEGIN
                     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs records cannot be deleted';
                 END;"
            );
            DB::unprepared(
                "CREATE TRIGGER trg_call_logs_no_update BEFORE UPDATE ON call_logs
                 FOR EACH ROW BEGIN
                     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'call_logs records are append-only';
                 END;"
            );
            DB::unprepared(
                "CREATE TRIGGER trg_call_logs_no_delete BEFORE DELETE ON call_logs
                 FOR EACH ROW BEGIN
                     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'call_logs records cannot be deleted';
                 END;"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_call_logs_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_call_logs_no_delete');
        }

        Schema::dropIfExists('audit_logs');
    }
};
