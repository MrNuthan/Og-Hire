<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase11UsersTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function makeUser(string $roleSlug, ?string $name = null): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create([
            'username' => $roleSlug . '.' . uniqid(),
            'name' => $name ?? ('Test ' . $role->name),
            'password' => 'StrongPass#2026',
            'role_id' => $role->id,
            'is_active' => true,
            'force_password_change' => false,
        ]);
    }

    public function test_user_and_role_management_protections_and_audit_logging(): void
    {
        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $admin = $this->makeUser('admin-md', 'Primary Admin');

        // Non-admin blocked (403)
        $this->actingAs($hr);
        $this->getJson('/api/users')->assertStatus(403);
        $this->putJson('/api/roles/hr-manager/capabilities', ['capabilities' => ['can_view_reports']])->assertStatus(403);

        $this->actingAs($admin);

        // List users + capability groups
        $list = $this->getJson('/api/users')->assertOk();
        $this->assertArrayHasKey('capability_groups', $list->json());
        $this->assertArrayNotHasKey('password', $list->json('results.0'));

        // Cannot deactivate self (422)
        $this->postJson("/api/users/{$admin->public_id}/toggle-active")->assertStatus(422);

        // Cannot remove own admin access by changing role (422)
        $this->putJson("/api/users/{$admin->public_id}", ['role' => 'hr-manager'])->assertStatus(422);

        // Cannot remove can_manage_users from own role (422)
        $this->putJson('/api/roles/admin-md/capabilities', ['capabilities' => ['can_view_reports']])->assertStatus(422);

        // Create second admin, then deactivate second admin succeeds; create recruiter user
        $admin2 = $this->postJson('/api/users', [
            'username' => 'second.admin',
            'name' => 'Second Admin',
            'role' => 'admin-md',
            'password' => 'SecondAdmin#2026',
            'password_confirmation' => 'SecondAdmin#2026',
        ])->assertStatus(201)->assertJsonPath('force_password_change', true);

        $admin2Id = $admin2->json('id');
        $this->postJson("/api/users/{$admin2Id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);

        // Update HR Manager role capabilities and verify immediate effect + audit log
        $this->putJson('/api/roles/hr-manager/capabilities', [
            'capabilities' => ['can_view_all_candidates', 'can_view_reports'],
        ])->assertOk();

        $this->assertTrue($hr->fresh()->hasCapability('can_view_reports'));
        $this->assertFalse($hr->fresh()->hasCapability('can_assign_candidates'));

        // Audit logs recorded without exposing passwords
        $this->assertTrue(AuditLog::query()->where('action', 'USER_CREATED')->where('object_id', $admin2Id)->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'ROLE_CAPABILITIES_UPDATED')->where('object_id', 'hr-manager')->exists());

        // Audit log must never contain the plaintext password
        $auditEntry = AuditLog::query()->where('action', 'USER_CREATED')->where('object_id', $admin2Id)->first();
        $this->assertStringNotContainsString('SecondAdmin#2026', (string) $auditEntry->new_values);
    }

    // ── Initial password creation and first-login flow ───────────────────

    public function test_user_creation_requires_password_and_confirmation(): void
    {
        $admin = $this->makeUser('admin-md', 'Admin PW Test');
        $this->actingAs($admin);

        // Missing password
        $this->postJson('/api/users', [
            'username' => 'nopw.user',
            'name' => 'No Password User',
            'role' => 'hr-manager',
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        // Password too short
        $this->postJson('/api/users', [
            'username' => 'shortpw.user',
            'name' => 'Short PW User',
            'role' => 'hr-manager',
            'password' => 'Short1',
            'password_confirmation' => 'Short1',
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        // Password confirmation mismatch
        $this->postJson('/api/users', [
            'username' => 'mismatch.user',
            'name' => 'Mismatch PW User',
            'role' => 'hr-manager',
            'password' => 'ValidPass#2026',
            'password_confirmation' => 'DifferentPass#2026',
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        // No user created
        $this->assertEquals(1, User::query()->count()); // only the admin
    }

    public function test_created_user_first_login_forces_password_change_then_dashboard_access(): void
    {
        $admin = $this->makeUser('admin-md', 'Admin First Login');
        $this->actingAs($admin);

        $initPw = 'InitialPass#2026';

        // Admin creates the new employee
        $created = $this->postJson('/api/users', [
            'username' => 'newemployee',
            'name' => 'New Employee',
            'role' => 'hr-manager',
            'password' => $initPw,
            'password_confirmation' => $initPw,
        ])->assertStatus(201)
            ->assertJsonPath('force_password_change', true)
            ->assertJsonMissingPath('password');

        // Password must be hashed (not stored plain-text)
        $dbUser = User::query()->where('username', 'newemployee')->firstOrFail();
        $this->assertNotEquals($initPw, $dbUser->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($initPw, $dbUser->password));

        // ── Employee first login ──
        $this->app['auth']->forgetGuards(); // start fresh session
        $loginRes = $this->postJson('/api/auth/login', [
            'username' => 'newemployee',
            'password' => $initPw,
        ])->assertOk()
            ->assertJsonPath('force_password_change', true)
            ->assertJsonPath('username', 'newemployee');

        // Blocked from normal API endpoints (force_password_change = true)
        $this->getJson('/api/me')->assertStatus(403)
            ->assertJsonPath('force_password_change', true);

        // Web routes redirect to password change
        $this->get('/work')->assertRedirect(route('auth.password-change'));
        $this->get('/dashboard')->assertRedirect(route('auth.password-change'));

        // Password change page itself is accessible
        $this->get('/password/change')->assertOk();

        // ── Employee changes password ──
        $newPw = 'ChangedPass#2026';
        $this->postJson('/api/auth/password-change', [
            'current_password' => $initPw,
            'new_password' => $newPw,
            'new_password_confirmation' => $newPw,
        ])->assertOk()->assertJsonPath('force_password_change', false);

        // Now employee can access normal endpoints
        $this->getJson('/api/me')->assertOk()
            ->assertJsonPath('username', 'newemployee');
        $this->getJson('/api/dashboard')->assertOk();

        // Web routes are now accessible
        $this->get('/work')->assertOk();

        // Old password no longer works
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/auth/login', [
            'username' => 'newemployee',
            'password' => $initPw,
        ])->assertStatus(401);

        // New password works
        $this->postJson('/api/auth/login', [
            'username' => 'newemployee',
            'password' => $newPw,
        ])->assertOk()
            ->assertJsonPath('force_password_change', false);
    }
}
