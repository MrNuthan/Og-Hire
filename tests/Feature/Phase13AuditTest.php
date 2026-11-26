<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Phase13AuditTest extends TestCase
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

    public function test_audit_listing_filtering_redaction_authorization_and_immutability(): void
    {
        $admin = $this->makeUser('admin-md', 'Admin Actor');
        $hr = $this->makeUser('hr-manager', 'HR Viewer');
        $rec = $this->makeUser('recruiter-caller', 'Caller Blocked');

        $service = app(AuditService::class);
        $log = $service->record(
            $admin,
            'USER_UPDATED',
            'User',
            'USR-0001',
            ['name' => 'Old', 'password' => 'secret123', 'pan' => 'ABCDE1234F'],
            ['name' => 'New', 'token' => 'tok_xyz']
        );

        // Caller lacks can_manage_users / can_view_reports -> 403
        $this->actingAs($rec);
        $this->getJson('/api/audit')->assertStatus(403);

        // HR Manager (can_view_reports) can list, filter, and view detail with redaction
        $this->actingAs($hr);
        $list = $this->getJson('/api/audit?object_type=User&action=USER_UPDATED')->assertOk();
        $this->assertSame(1, $list->json('count'));
        $this->assertSame('[REDACTED]', $list->json('results.0.before_json.password'));
        $this->assertSame('[REDACTED]', $list->json('results.0.before_json.pan'));
        $this->assertSame('[REDACTED]', $list->json('results.0.after_json.token'));

        $this->getJson("/api/audit/{$log->public_id}")
            ->assertOk()
            ->assertJsonPath('object_id', 'USR-0001');

        // Model-level immutability rejects update & delete
        $this->expectException(LogicException::class);
        $log->update(['action' => 'TAMPERED']);
    }
}
