<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    // ── A. Happy-path: creates admin successfully ─────────────────────────

    public function test_creates_admin_with_all_12_capabilities(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.test',
            '--name'     => 'OG Hire Admin',
            '--password' => 'SecureAdmin#2026',
        ])->assertSuccessful();

        $user = User::query()
            ->with('role.capabilities')
            ->where('username', 'admin.test')
            ->firstOrFail();

        $this->assertTrue($user->is_active);
        $this->assertFalse($user->force_password_change);
        $this->assertEquals(0, $user->failed_login_attempts);

        $role = Role::query()->where('slug', 'admin-md')->firstOrFail();
        $this->assertEquals($role->id, $user->role_id);

        $caps = $user->capabilities();
        $required = [
            'can_manage_users', 'can_manage_masters', 'can_view_all_candidates',
            'can_import_candidates', 'can_assign_candidates', 'can_log_calls',
            'can_schedule_interviews', 'can_submit_feedback', 'can_propose_offer',
            'can_approve_offer', 'can_view_reports', 'can_upload_resume',
        ];
        foreach ($required as $cap) {
            $this->assertContains($cap, $caps, "Missing capability: {$cap}");
        }
        $this->assertCount(12, array_intersect($required, $caps));
    }

    public function test_password_is_hashed_and_verifiable(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.hashcheck',
            '--name'     => 'Hash Check Admin',
            '--password' => 'VerifyHash#2026',
        ])->assertSuccessful();

        $user = User::query()->where('username', 'admin.hashcheck')->firstOrFail();

        // Password must NOT be stored in plaintext
        $this->assertNotEquals('VerifyHash#2026', $user->password);

        // Hash must verify correctly
        $this->assertTrue(Hash::check('VerifyHash#2026', $user->password));
    }

    public function test_public_id_is_assigned(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.pubid',
            '--name'     => 'Public ID Admin',
            '--password' => 'PublicId#20260',
        ])->assertSuccessful();

        $user = User::query()->where('username', 'admin.pubid')->firstOrFail();
        $this->assertNotNull($user->public_id);
        $this->assertStringStartsWith('USR', $user->public_id);
    }

    // ── B. Duplicate prevention ───────────────────────────────────────────

    public function test_duplicate_active_admin_is_blocked(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.first',
            '--name'     => 'First Admin',
            '--password' => 'FirstAdmin#2026',
        ])->assertSuccessful();

        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.second',
            '--name'     => 'Second Admin',
            '--password' => 'SecondAdmin#2026',
        ])->assertFailed();
    }

    public function test_duplicate_username_is_rejected(): void
    {
        // Pre-create a user with the same username using a different role
        $role = Role::query()->where('slug', 'hr-manager')->firstOrFail();
        User::query()->create([
            'username'              => 'admin.duplicate',
            'name'                  => 'Existing HR',
            'password'              => 'ExistingHR#2026',
            'role_id'               => $role->id,
            'is_active'             => true,
            'force_password_change' => false,
        ]);

        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.duplicate',
            '--name'     => 'Admin Dup',
            '--password' => 'AdminDup#20260',
        ])->assertFailed();
    }

    // ── C. Validation failures ────────────────────────────────────────────

    public function test_empty_username_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => '',
            '--name'     => 'Some Admin',
            '--password' => 'SomeAdmin#2026',
        ])->assertFailed();

        $this->assertEquals(0, User::query()->count());
    }

    public function test_short_username_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'ab',
            '--name'     => 'Short User',
            '--password' => 'ShortUser#2026',
        ])->assertFailed();
    }

    public function test_username_with_invalid_chars_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin user!',
            '--name'     => 'Invalid Chars',
            '--password' => 'InvalidChars#2026',
        ])->assertFailed();
    }

    public function test_empty_name_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.valid',
            '--name'     => '',
            '--password' => 'SomeAdmin#2026',
        ])->assertFailed();

        $this->assertEquals(0, User::query()->count());
    }

    public function test_short_password_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.shortpw',
            '--name'     => 'Short PW Admin',
            '--password' => 'Short1',
        ])->assertFailed();

        $this->assertEquals(0, User::query()->count());
    }

    public function test_nine_char_password_is_rejected(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.nine',
            '--name'     => 'Nine Char Admin',
            '--password' => 'NineChar9',
        ])->assertFailed();
    }

    public function test_ten_char_password_is_accepted(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.ten',
            '--name'     => 'Ten Char Admin',
            '--password' => 'TenChars10',
        ])->assertSuccessful();
    }

    // ── D. Role / seeder missing ──────────────────────────────────────────

    public function test_missing_admin_md_role_causes_failure(): void
    {
        // Delete the role (cascade should clear capabilities too)
        \Illuminate\Support\Facades\DB::table('role_capabilities')
            ->whereIn('role_id', \Illuminate\Support\Facades\DB::table('roles')->where('slug', 'admin-md')->pluck('id'))
            ->delete();
        \Illuminate\Support\Facades\DB::table('roles')->where('slug', 'admin-md')->delete();

        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.norole',
            '--name'     => 'No Role Admin',
            '--password' => 'NoRole#20261',
        ])->assertFailed();
    }

    // ── E. Post-creation: login succeeds with correct credentials ─────────

    public function test_created_admin_can_authenticate_via_api(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.login',
            '--name'     => 'Login Admin',
            '--password' => 'LoginAdmin#2026',
        ])->assertSuccessful();

        $response = $this->postJson('/api/auth/login', [
            'username' => 'admin.login',
            'password' => 'LoginAdmin#2026',
        ]);

        $response->assertOk()
            ->assertJsonPath('username', 'admin.login')
            ->assertJsonPath('role', 'Admin / MD');
    }

    public function test_created_admin_cannot_login_with_wrong_password(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.badpw',
            '--name'     => 'Bad PW Admin',
            '--password' => 'CorrectPW#2026',
        ])->assertSuccessful();

        $this->postJson('/api/auth/login', [
            'username' => 'admin.badpw',
            'password' => 'WrongPassword#2026',
        ])->assertStatus(401);
    }

    public function test_transaction_rolls_back_on_failure(): void
    {
        User::creating(function (): bool {
            throw new \RuntimeException('Simulated persistence failure');
        });

        try {
            $this->artisan('oghire:create-admin', [
                '--username' => 'admin.rollback',
                '--name'     => 'Rollback Admin',
                '--password' => 'Rollback#2026',
            ])->assertFailed();

            $this->assertEquals(0, User::query()->count());
        } finally {
            User::flushEventListeners();
        }
    }

    public function test_admin_login_regenerates_session_and_accesses_dashboard(): void
    {
        $this->artisan('oghire:create-admin', [
            '--username' => 'admin.session',
            '--name'     => 'Session Admin',
            '--password' => 'SessionAdmin#2026',
        ])->assertSuccessful();

        $this->startSession();
        $oldSessionId = session()->getId();

        $this->postJson('/api/auth/login', [
            'username' => 'admin.session',
            'password' => 'SessionAdmin#2026',
        ])->assertOk();

        $this->assertNotEquals($oldSessionId, session()->getId());

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('username', 'admin.session');

        $this->getJson('/api/dashboard')
            ->assertOk();

        $this->postJson('/api/auth/logout')
            ->assertOk();

        $this->getJson('/api/me')
            ->assertStatus(401);
    }
}
