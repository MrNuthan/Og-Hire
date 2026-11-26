<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableRecordException;
use App\Models\AuditLog;
use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\InterviewFeedback;
use App\Models\Offer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1DatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seeders_populated_exact_roles_designations_and_call_outcomes(): void
    {
        $this->assertSame(5, Role::query()->count());
        $this->assertSame(16, Designation::query()->count());
        $this->assertSame(8, CallOutcome::query()->count());

        $adminRole = Role::query()->where('slug', 'admin-md')->firstOrFail();
        $this->assertCount(12, $adminRole->capabilities);

        if (DB::getDriverName() === 'mysql') {
            $col = DB::selectOne(
                "SELECT COLUMN_NAME, EXTRA
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'active_mobile_key'"
            );
            $this->assertNotNull($col);
            $this->assertStringContainsString('STORED GENERATED', strtoupper((string) $col->EXTRA));

            $triggers = collect(DB::select(
                "SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()"
            ))->pluck('TRIGGER_NAME')->all();

            $this->assertContains('trg_audit_logs_no_update', $triggers);
            $this->assertContains('trg_audit_logs_no_delete', $triggers);
            $this->assertContains('trg_call_logs_no_update', $triggers);
            $this->assertContains('trg_call_logs_no_delete', $triggers);
        }
    }

    public function test_candidate_public_id_and_unicode_storage(): void
    {
        $des = Designation::query()->firstOrFail();

        $active = Candidate::query()->create([
            'name' => 'ಅನಿತಾ ರಾವ್',
            'mobile_raw' => '+91 9900112233',
            'mobile_normalized' => '+919900112233',
            'has_missing_mobile' => false,
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);

        $this->assertStringStartsWith('CND_', $active->public_id);
        $this->assertSame('ಅನಿತಾ ರಾವ್', $active->fresh()->name);

        if (DB::getDriverName() === 'mysql') {
            $this->expectException(UniqueConstraintViolationException::class);
            Candidate::query()->create([
                'name' => 'Duplicate Active',
                'mobile_raw' => '+919900112233',
                'mobile_normalized' => '+919900112233',
                'has_missing_mobile' => false,
                'designation_id' => $des->id,
                'stage' => 'SCREENED',
                'is_active' => true,
            ]);
        }
    }

    public function test_call_logs_and_audit_logs_are_immutable_in_eloquent(): void
    {
        $role = Role::query()->where('slug', 'hr-manager')->firstOrFail();
        $user = User::query()->create([
            'username' => 'qa.hr.' . uniqid(),
            'name' => 'QA HR',
            'password' => Hash::driver('argon2id')->make('TestPass123!'),
            'role_id' => $role->id,
        ]);
        $des = Designation::query()->firstOrFail();
        $cand = Candidate::query()->create([
            'name' => 'Test Cand',
            'mobile_raw' => '+919800000001',
            'mobile_normalized' => '+919800000001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'is_active' => true,
        ]);
        $outcome = CallOutcome::query()->where('code', 'CONNECTED')->firstOrFail();

        $call = CallLog::query()->create([
            'candidate_id' => $cand->id,
            'outcome_id' => $outcome->id,
            'attempt_no' => 1,
            'remarks' => 'Initial call',
            'logged_by_user_id' => $user->id,
        ]);

        $audit = AuditLog::query()->create([
            'actor_user_id' => $user->id,
            'action' => 'CANDIDATE_CREATED',
            'object_type' => 'Candidate',
            'object_id' => $cand->public_id,
            'after_json' => ['stage' => 'SCREENED'],
        ]);

        try {
            $call->update(['remarks' => 'Tampered']);
            $this->fail('Expected ImmutableRecordException for CallLog update');
        } catch (ImmutableRecordException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        try {
            $audit->delete();
            $this->fail('Expected ImmutableRecordException for AuditLog delete');
        } catch (ImmutableRecordException $e) {
            $this->assertStringContainsString('cannot be deleted', $e->getMessage());
        }

        if (DB::getDriverName() === 'mysql') {
            $this->expectException(QueryException::class);
            DB::table('call_logs')->where('id', $call->id)->update(['remarks' => 'Raw Tamper']);
        }
    }

    public function test_offer_reproposal_versioning_and_interview_feedback_uniqueness(): void
    {
        $role = Role::query()->where('slug', 'admin-md')->firstOrFail();
        $user = User::query()->create([
            'username' => 'qa.md.' . uniqid(),
            'name' => 'QA MD',
            'password' => Hash::driver('argon2id')->make('TestPass123!'),
            'role_id' => $role->id,
        ]);
        $des = Designation::query()->firstOrFail();
        $cand = Candidate::query()->create([
            'name' => 'Offer Cand',
            'mobile_raw' => '+919800000002',
            'mobile_normalized' => '+919800000002',
            'designation_id' => $des->id,
            'stage' => 'INTERVIEW',
            'is_active' => true,
        ]);

        $offer1 = Offer::query()->create([
            'candidate_id' => $cand->id,
            'proposal_version' => 1,
            'proposed_ctc' => 1200000.00,
            'proposed_by_user_id' => $user->id,
            'status' => 'Rejected',
            'decided_by_user_id' => $user->id,
            'decided_at' => now(),
            'decision_notes' => 'Too high',
        ]);

        $offer2 = Offer::query()->create([
            'candidate_id' => $cand->id,
            'previous_offer_id' => $offer1->id,
            'proposal_version' => 2,
            'proposed_ctc' => 1050000.00,
            'proposed_by_user_id' => $user->id,
            'status' => 'Pending MD Approval',
        ]);

        $this->assertSame($offer1->id, $offer2->previousOffer->id);

        $round = DesignationRound::query()->create([
            'designation_id' => $des->id,
            'round_name' => 'Round 1',
            'round_order' => 1,
            'is_deciding' => true,
        ]);

        $itv = Interview::query()->create([
            'candidate_id' => $cand->id,
            'designation_round_id' => $round->id,
            'scheduled_at' => now()->addDay(),
            'mode' => 'Google Meet',
            'status' => 'Scheduled',
            'created_by_user_id' => $user->id,
        ]);

        InterviewFeedback::query()->create([
            'interview_id' => $itv->id,
            'panel_user_id' => $user->id,
            'verdict' => 'PASS',
            'notes' => 'Good',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);
        InterviewFeedback::query()->create([
            'interview_id' => $itv->id,
            'panel_user_id' => $user->id,
            'verdict' => 'HOLD',
            'notes' => 'Duplicate attempt',
        ]);
    }

    public function test_interactive_create_admin_command_creates_argon2id_user(): void
    {
        $uname = 'qa.admin.' . uniqid();

        $this->artisan('oghire:create-admin')
            ->expectsQuestion('Admin username', $uname)
            ->expectsQuestion('Full name', 'QA Admin')
            ->expectsQuestion('Password (minimum 10 characters)', 'StrongPass#2026')
            ->expectsQuestion('Confirm password', 'StrongPass#2026')
            ->assertExitCode(0);

        $created = User::query()->where('username', $uname)->firstOrFail();
        $this->assertStringStartsWith('USR_', $created->public_id);
        $this->assertStringStartsWith('$argon2id$', $created->password);
        $this->assertTrue($created->hasCapability('can_manage_users'));
    }
}
