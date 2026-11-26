<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Designation;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\Offer;
use App\Models\Resume;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class Phase2AuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function makeUser(string $roleSlug, array $overrides = []): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create(array_merge([
            'username' => $roleSlug . '.' . uniqid(),
            'name' => 'Test ' . $role->name,
            'password' => 'StrongPass#2026',
            'role_id' => $role->id,
            'is_active' => true,
            'force_password_change' => false,
        ], $overrides));
    }

    public function test_login_regenerates_session_and_me_returns_capabilities(): void
    {
        $user = $this->makeUser('hr-manager', ['username' => 'deepa.hr']);
        $this->assertStringStartsWith('$argon2id$', $user->password);

        $this->startSession();
        $oldSessionId = session()->getId();

        $res = $this->postJson('/api/auth/login', [
            'username' => 'deepa.hr',
            'password' => 'StrongPass#2026',
        ]);

        $res->assertOk()
            ->assertJsonPath('username', 'deepa.hr')
            ->assertJsonPath('role', 'HR Manager')
            ->assertJsonPath('force_password_change', false);

        $this->assertNotSame($oldSessionId, session()->getId());

        $me = $this->getJson('/api/me');
        $me->assertOk()
            ->assertJsonFragment(['can_assign_candidates']);
    }

    public function test_invalid_credentials_and_inactive_user_return_consistent_401(): void
    {
        $this->makeUser('recruiter-caller', ['username' => 'inactive.rec', 'is_active' => false]);
        $this->makeUser('recruiter-caller', ['username' => 'active.rec', 'is_active' => true]);

        $r1 = $this->postJson('/api/auth/login', ['username' => 'unknown.user', 'password' => 'WrongPass']);
        $r2 = $this->postJson('/api/auth/login', ['username' => 'inactive.rec', 'password' => 'StrongPass#2026']);
        $r3 = $this->postJson('/api/auth/login', ['username' => 'active.rec', 'password' => 'WrongPass']);

        $r1->assertStatus(401)->assertJsonPath('detail', 'Invalid username or password.');
        $r2->assertStatus(401)->assertJsonPath('detail', 'Invalid username or password.');
        $r3->assertStatus(401)->assertJsonPath('detail', 'Invalid username or password.');
    }

    public function test_five_failed_attempts_trigger_fifteen_minute_lockout_and_reset_after_expiry(): void
    {
        $user = $this->makeUser('recruiter-caller', ['username' => 'lock.rec']);

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/auth/login', [
                'username' => 'lock.rec',
                'password' => 'WrongPass',
            ])->assertStatus(401);
        }

        // 5th failure triggers 15-minute lockout
        $this->postJson('/api/auth/login', [
            'username' => 'lock.rec',
            'password' => 'WrongPass',
        ])->assertStatus(423);

        $user->refresh();
        $this->assertSame(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);

        // Correct password is still blocked while locked
        $this->postJson('/api/auth/login', [
            'username' => 'lock.rec',
            'password' => 'StrongPass#2026',
        ])->assertStatus(423);

        // After 16 minutes, login succeeds and resets failed_login_attempts
        $this->travel(16)->minutes();

        $this->postJson('/api/auth/login', [
            'username' => 'lock.rec',
            'password' => 'StrongPass#2026',
        ])->assertOk();

        $user->refresh();
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
    }

    public function test_logout_invalidates_session(): void
    {
        $this->makeUser('hr-manager', ['username' => 'logout.hr']);

        $this->postJson('/api/auth/login', [
            'username' => 'logout.hr',
            'password' => 'StrongPass#2026',
        ])->assertOk();

        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_forced_password_change_blocks_api_until_changed_and_invalidates_other_sessions(): void
    {
        $user = $this->makeUser('recruiter-caller', [
            'username' => 'forced.rec',
            'force_password_change' => true,
        ]);

        // Seed another active database session for this user
        DB::table('sessions')->insert([
            'id' => 'other_session_' . uniqid(),
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestAgent',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => time(),
        ]);

        $this->postJson('/api/auth/login', [
            'username' => 'forced.rec',
            'password' => 'StrongPass#2026',
        ])->assertOk()->assertJsonPath('force_password_change', true);

        // Blocked from protected endpoints until password is changed
        $this->getJson('/api/me')
            ->assertStatus(403)
            ->assertJsonPath('force_password_change', true);

        // Wrong current password rejected
        $this->postJson('/api/auth/password-change', [
            'current_password' => 'WrongCurrent',
            'new_password' => 'NewStrongPass#2026',
            'new_password_confirmation' => 'NewStrongPass#2026',
        ])->assertStatus(422);

        // Valid password change clears flag & deletes other sessions
        $this->postJson('/api/auth/password-change', [
            'current_password' => 'StrongPass#2026',
            'new_password' => 'NewStrongPass#2026',
            'new_password_confirmation' => 'NewStrongPass#2026',
        ])->assertOk()->assertJsonPath('force_password_change', false);

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->getJson('/api/me')->assertOk();
    }

    public function test_capability_middleware_enforces_401_and_403(): void
    {
        $this->getJson('/api/users/probe')->assertStatus(401);

        $hr = $this->makeUser('hr-manager');
        $this->actingAs($hr);
        $this->getJson('/api/users/probe')->assertStatus(403);
        $this->getJson('/api/reports/probe')->assertOk();

        $admin = $this->makeUser('admin-md');
        $this->actingAs($admin);
        $this->getJson('/api/users/probe')->assertOk();
    }

    public function test_record_level_policies_enforce_candidate_interview_offer_and_resume_access(): void
    {
        $des = Designation::query()->firstOrFail();
        $recruiter1 = $this->makeUser('recruiter-caller');
        $recruiter2 = $this->makeUser('recruiter-caller');
        $panel1 = $this->makeUser('interviewer-panel');
        $panel2 = $this->makeUser('interviewer-panel');
        $hr = $this->makeUser('hr-manager');
        $md = $this->makeUser('admin-md');

        $cand = Candidate::query()->create([
            'name' => 'Assigned Cand',
            'mobile_raw' => '+919845000001',
            'mobile_normalized' => '+919845000001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $recruiter1->id,
            'is_active' => true,
        ]);

        $this->assertTrue(Gate::forUser($recruiter1)->allows('view', $cand));
        $this->assertTrue(Gate::forUser($recruiter1)->allows('logCall', $cand));
        $this->assertFalse(Gate::forUser($recruiter2)->allows('view', $cand));
        $this->assertFalse(Gate::forUser($recruiter2)->allows('logCall', $cand));
        $this->assertTrue(Gate::forUser($hr)->allows('view', $cand));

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
            'created_by_user_id' => $hr->id,
        ]);
        $itv->panelMembers()->attach($panel1->id);

        $this->assertTrue(Gate::forUser($panel1)->allows('view', $itv));
        $this->assertTrue(Gate::forUser($panel1)->allows('submitFeedback', $itv));
        $this->assertFalse(Gate::forUser($panel2)->allows('view', $itv));
        $this->assertFalse(Gate::forUser($panel2)->allows('submitFeedback', $itv));

        $offer = Offer::query()->create([
            'candidate_id' => $cand->id,
            'proposal_version' => 1,
            'proposed_ctc' => 900000,
            'proposed_by_user_id' => $hr->id,
            'status' => 'Pending MD Approval',
        ]);
        $this->assertTrue(Gate::forUser($hr)->allows('propose', Offer::class));
        $this->assertFalse(Gate::forUser($hr)->allows('decide', $offer));
        $this->assertTrue(Gate::forUser($md)->allows('decide', $offer));

        $resume = Resume::query()->create([
            'candidate_id' => $cand->id,
            'version' => 1,
            'original_filename' => 'cv.pdf',
            'storage_filename' => 'abc.pdf',
            'storage_path' => 'resumes/abc.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
            'uploaded_by_user_id' => $recruiter1->id,
        ]);
        $this->assertTrue(Gate::forUser($recruiter1)->allows('download', $resume));
        $this->assertFalse(Gate::forUser($recruiter2)->allows('download', $resume));
        $this->assertTrue(Gate::forUser($hr)->allows('download', $resume));
    }

    public function test_ip_based_throttling_enforces_429_after_twenty_login_attempts(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.99'])
                ->postJson('/api/auth/login', [
                    'username' => 'throttle.user.' . $i,
                    'password' => 'WrongPass',
                ])->assertStatus(401);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.99'])
            ->postJson('/api/auth/login', [
                'username' => 'throttle.user.21',
                'password' => 'WrongPass',
            ])->assertStatus(429);
    }

    public function test_missing_or_invalid_csrf_token_is_rejected_for_state_changing_api_requests(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            $this->postJson('/api/auth/login', [
                'username' => 'nobody',
                'password' => 'WrongPass',
            ])->assertStatus(419);

            $this->withHeaders(['X-CSRF-TOKEN' => 'invalid-csrf-token'])
                ->postJson('/api/auth/login', [
                    'username' => 'nobody',
                    'password' => 'WrongPass',
                ])->assertStatus(419);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_me_never_exposes_password_hashes_lockout_internals_or_session_data(): void
    {
        $user = $this->makeUser('hr-manager', ['username' => 'safe.me']);

        $this->postJson('/api/auth/login', [
            'username' => 'safe.me',
            'password' => 'StrongPass#2026',
        ])->assertOk();

        $me = $this->getJson('/api/me')->assertOk();
        $data = $me->json();

        $this->assertSame(['id', 'username', 'name', 'role', 'capabilities', 'force_password_change'], array_keys($data));
        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
        $this->assertArrayNotHasKey('failed_login_attempts', $data);
        $this->assertArrayNotHasKey('locked_until', $data);
        $this->assertArrayNotHasKey('last_login_at', $data);
    }

    public function test_capability_changes_are_reflected_immediately_without_stale_cache(): void
    {
        $hr = $this->makeUser('hr-manager', ['username' => 'cap.live']);

        $this->postJson('/api/auth/login', [
            'username' => 'cap.live',
            'password' => 'StrongPass#2026',
        ])->assertOk();

        $this->getJson('/api/users/probe')->assertStatus(403);

        DB::table('role_capabilities')->insert([
            'role_id' => $hr->role_id,
            'capability' => 'can_manage_users',
        ]);

        $this->getJson('/api/users/probe')->assertOk();

        DB::table('role_capabilities')
            ->where('role_id', $hr->role_id)
            ->where('capability', 'can_manage_users')
            ->delete();

        $this->getJson('/api/users/probe')->assertStatus(403);
    }

    public function test_inactive_user_cannot_continue_using_existing_authenticated_session(): void
    {
        $user = $this->makeUser('hr-manager', ['username' => 'deactivated.live']);

        $this->postJson('/api/auth/login', [
            'username' => 'deactivated.live',
            'password' => 'StrongPass#2026',
        ])->assertOk();

        $this->getJson('/api/me')->assertOk();

        $user->update(['is_active' => false]);

        $this->getJson('/api/me')->assertStatus(401);

        // Session was invalidated, so re-activating the user does not resurrect the old session
        $user->update(['is_active' => true]);
        $this->getJson('/api/me')->assertStatus(401);
    }
}
