<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MySqlPhase1IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL integration test requires DB_CONNECTION=mysql DB_DATABASE=og_hire_test.');
        }

        $dbName = DB::connection()->getDatabaseName();
        if ($dbName !== 'og_hire_test') {
            $this->fail("Safety abort: expected og_hire_test, got {$dbName}. Never run against og_hire.");
        }
    }

    public function test_mysql_active_mobile_key_uniqueness_and_inactive_or_null_cases(): void
    {
        $this->assertSame('mysql', DB::getDriverName());
        $this->assertSame('og_hire_test', DB::connection()->getDatabaseName());

        $des = Designation::query()->firstOrFail();

        // 1. Active candidate + mobile
        $active1 = Candidate::query()->create([
            'name' => 'Active Candidate 1',
            'mobile_raw' => '+91 9845012345',
            'mobile_normalized' => '+919845012345',
            'has_missing_mobile' => false,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);

        // 2. Inactive candidate with same mobile (alongside active) -> succeeds
        $inactive1 = Candidate::query()->create([
            'name' => 'Inactive Duplicate 1',
            'mobile_raw' => '+91 9845012345',
            'mobile_normalized' => '+919845012345',
            'has_missing_mobile' => false,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => false,
            'inactive_reason' => 'Duplicate mobile 1',
            'merged_into_candidate_id' => $active1->id,
        ]);

        // 3. Multiple inactive candidates with same mobile -> succeeds
        $inactive2 = Candidate::query()->create([
            'name' => 'Inactive Duplicate 2',
            'mobile_raw' => '+91 9845012345',
            'mobile_normalized' => '+919845012345',
            'has_missing_mobile' => false,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => false,
            'inactive_reason' => 'Duplicate mobile 2',
            'merged_into_candidate_id' => $active1->id,
        ]);
        $this->assertFalse($inactive1->is_active);
        $this->assertFalse($inactive2->is_active);

        // 4. Multiple active candidates with NULL mobile_normalized -> succeeds
        $null1 = Candidate::query()->create([
            'name' => 'Missing Mobile 1',
            'mobile_raw' => null,
            'mobile_normalized' => null,
            'has_missing_mobile' => true,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);
        $null2 = Candidate::query()->create([
            'name' => 'Missing Mobile 2',
            'mobile_raw' => null,
            'mobile_normalized' => null,
            'has_missing_mobile' => true,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);
        $this->assertNotSame($null1->id, $null2->id);

        // 5. Second active candidate with identical mobile_normalized -> must fail
        $this->expectException(UniqueConstraintViolationException::class);
        Candidate::query()->create([
            'name' => 'Duplicate Active Candidate',
            'mobile_raw' => '+919845012345',
            'mobile_normalized' => '+919845012345',
            'has_missing_mobile' => false,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);
    }

    public function test_mysql_immutability_triggers_reject_raw_sql_update_and_delete(): void
    {
        $role = Role::query()->where('slug', 'hr-manager')->firstOrFail();
        $user = User::query()->create([
            'username' => 'mysql.hr.' . uniqid(),
            'name' => 'MySQL HR',
            'password' => Hash::driver('argon2id')->make('TestPass#2026'),
            'role_id' => $role->id,
        ]);
        $des = Designation::query()->firstOrFail();
        $cand = Candidate::query()->create([
            'name' => 'Trigger Test Cand',
            'mobile_raw' => '+919811112222',
            'mobile_normalized' => '+919811112222',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);
        $outcome = CallOutcome::query()->where('code', 'CONNECTED')->firstOrFail();

        $call = CallLog::query()->create([
            'candidate_id' => $cand->id,
            'outcome_id' => $outcome->id,
            'attempt_no' => 1,
            'remarks' => 'Original call',
            'logged_by_user_id' => $user->id,
        ]);

        $audit = AuditLog::query()->create([
            'actor_user_id' => $user->id,
            'action' => 'CANDIDATE_CREATED',
            'object_type' => 'Candidate',
            'object_id' => $cand->public_id,
            'after_json' => ['stage' => 'SCREENED'],
        ]);

        // 1. Raw SQL UPDATE on audit_logs
        try {
            DB::table('audit_logs')->where('id', $audit->id)->update(['action' => 'TAMPERED']);
            $this->fail('Expected MySQL trigger to reject UPDATE on audit_logs.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('audit_logs records are immutable', $e->getMessage());
        }

        // 2. Raw SQL DELETE on audit_logs
        try {
            DB::table('audit_logs')->where('id', $audit->id)->delete();
            $this->fail('Expected MySQL trigger to reject DELETE on audit_logs.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('audit_logs records cannot be deleted', $e->getMessage());
        }

        // 3. Raw SQL UPDATE on call_logs
        try {
            DB::table('call_logs')->where('id', $call->id)->update(['remarks' => 'Tampered']);
            $this->fail('Expected MySQL trigger to reject UPDATE on call_logs.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('call_logs records are append-only', $e->getMessage());
        }

        // 4. Raw SQL DELETE on call_logs
        try {
            DB::table('call_logs')->where('id', $call->id)->delete();
            $this->fail('Expected MySQL trigger to reject DELETE on call_logs.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('call_logs records cannot be deleted', $e->getMessage());
        }
    }

    public function test_admin_command_rejects_duplicate_username_mismatch_and_never_outputs_password(): void
    {
        $secretPass = 'UltraSecret#2026';

        // Create initial admin
        $this->artisan('oghire:create-admin')
            ->expectsQuestion('Admin username', 'admin.one')
            ->expectsQuestion('Full name', 'Admin One')
            ->expectsQuestion('Password (minimum 10 characters)', $secretPass)
            ->expectsQuestion('Confirm password', $secretPass)
            ->doesntExpectOutputToContain($secretPass)
            ->assertExitCode(0);

        // Duplicate username rejected
        $this->artisan('oghire:create-admin')
            ->expectsQuestion('Admin username', 'admin.one')
            ->expectsOutputToContain('already exists')
            ->assertExitCode(1);

        // Password confirmation mismatch rejected & password never echoed
        $this->artisan('oghire:create-admin')
            ->expectsQuestion('Admin username', 'admin.two')
            ->expectsQuestion('Full name', 'Admin Two')
            ->expectsQuestion('Password (minimum 10 characters)', $secretPass)
            ->expectsQuestion('Confirm password', 'MismatchPass#2026')
            ->expectsOutputToContain('do not match')
            ->doesntExpectOutputToContain($secretPass)
            ->assertExitCode(1);
    }
}
