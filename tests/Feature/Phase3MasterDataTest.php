<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function makeUser(string $roleSlug): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::query()->create([
            'username' => $roleSlug . '.' . uniqid(),
            'name' => 'Test ' . $role->name,
            'password' => 'StrongPass#2026',
            'role_id' => $role->id,
            'is_active' => true,
            'force_password_change' => false,
        ]);
    }

    public function test_authorization_enforces_can_manage_masters_for_mutations(): void
    {
        $this->getJson('/api/masters')->assertStatus(401);
        $this->postJson('/api/masters/designations', ['name' => 'NewRole'])->assertStatus(401);

        $hr = $this->makeUser('hr-manager');
        $this->actingAs($hr);

        // Authenticated non-admin users can read master lists for dropdowns
        $this->getJson('/api/masters')->assertOk();

        // Mutations require can_manage_masters
        $this->postJson('/api/masters/designations', ['name' => 'UnauthorizedRole'])->assertStatus(403);
        $this->postJson('/api/masters/outcomes', [
            'code' => 'TEST_OUTCOME',
            'label' => 'Test',
            'stage_action' => 'hold',
        ])->assertStatus(403);
    }

    public function test_designation_crud_search_filter_duplicate_prevention_and_relationship_preservation(): void
    {
        $admin = $this->makeUser('admin-md');
        $this->actingAs($admin);

        // Create
        $created = $this->postJson('/api/masters/designations', [
            'name' => 'FinanceController',
            'requires_ceo_final' => true,
            'interview_probe' => 'Check statutory compliance depth.',
        ])->assertStatus(201);

        $publicId = $created->json('id');
        $this->assertSame('finance-controller', $created->json('slug'));

        // Duplicate name & slug prevented
        $this->postJson('/api/masters/designations', [
            'name' => 'financecontroller',
            'slug' => 'finance-controller-2',
        ])->assertStatus(422);

        $this->postJson('/api/masters/designations', [
            'name' => 'FinanceControllerTwo',
            'slug' => 'finance-controller',
        ])->assertStatus(422);

        // Attach a candidate to verify relationship preservation
        $desModel = Designation::query()->where('public_id', $publicId)->firstOrFail();
        $cand = Candidate::query()->create([
            'name' => 'Linked Candidate',
            'mobile_raw' => '+919845009999',
            'mobile_normalized' => '+919845009999',
            'designation_id' => $desModel->id,
            'stage' => 'NEW',
            'is_active' => true,
        ]);

        // Edit & Deactivate
        $this->putJson("/api/masters/designations/{$publicId}", [
            'requires_ceo_final' => false,
            'interview_probe' => 'Updated probe.',
        ])->assertOk()->assertJsonPath('requires_ceo_final', false);

        $this->postJson("/api/masters/designations/{$publicId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);

        // Candidate relationship remains intact
        $this->assertSame($desModel->id, $cand->fresh()->designation_id);

        // Search and filters
        $this->getJson('/api/masters?search=FinanceController&is_active=0')
            ->assertOk()
            ->assertJsonCount(1, 'designations')
            ->assertJsonPath('designations.0.id', $publicId);

        $this->getJson('/api/masters?search=FinanceController&is_active=1')
            ->assertOk()
            ->assertJsonCount(0, 'designations');
    }

    public function test_designation_criteria_crud_weight_validation_and_deactivation(): void
    {
        $admin = $this->makeUser('admin-md');
        $this->actingAs($admin);

        $des = Designation::query()->firstOrFail();

        // Invalid weights rejected
        $this->postJson("/api/masters/designations/{$des->public_id}/criteria", [
            'criterion' => 'Bad Weight Zero',
            'weight' => 0,
        ])->assertStatus(422);

        $this->postJson("/api/masters/designations/{$des->public_id}/criteria", [
            'criterion' => 'Bad Weight Over 100',
            'weight' => 101,
        ])->assertStatus(422);

        // Create valid criterion
        $crit = $this->postJson("/api/masters/designations/{$des->public_id}/criteria", [
            'criterion' => 'Domain Accuracy',
            'description' => 'Measures real-world domain fluency.',
            'weight' => 35,
            'sort_order' => 1,
        ])->assertStatus(201);

        $critId = $crit->json('id');

        // Edit & toggle active
        $this->putJson("/api/masters/designations/{$des->public_id}/criteria/{$critId}", [
            'weight' => 40,
            'sort_order' => 2,
        ])->assertOk()->assertJsonPath('weight', 40)->assertJsonPath('sort_order', 2);

        $this->postJson("/api/masters/designations/{$des->public_id}/criteria/{$critId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);
    }

    public function test_designation_rounds_crud_and_duplicate_order_and_deciding_constraints(): void
    {
        $admin = $this->makeUser('admin-md');
        $this->actingAs($admin);

        $des = Designation::query()->firstOrFail();

        $r1 = $this->postJson("/api/masters/designations/{$des->public_id}/rounds", [
            'round_name' => 'Technical Screening',
            'round_order' => 1,
            'is_deciding' => true,
            'is_ceo_final' => false,
        ])->assertStatus(201);

        // Duplicate round_order within designation rejected
        $this->postJson("/api/masters/designations/{$des->public_id}/rounds", [
            'round_name' => 'Duplicate Order',
            'round_order' => 1,
            'is_deciding' => false,
        ])->assertStatus(422);

        // Second active deciding round rejected
        $this->postJson("/api/masters/designations/{$des->public_id}/rounds", [
            'round_name' => 'Second Deciding',
            'round_order' => 2,
            'is_deciding' => true,
        ])->assertStatus(422);

        // Valid second round (CEO Final)
        $r2 = $this->postJson("/api/masters/designations/{$des->public_id}/rounds", [
            'round_name' => 'CEO Final',
            'round_order' => 2,
            'is_deciding' => false,
            'is_ceo_final' => true,
        ])->assertStatus(201);

        // Deactivate round 1
        $this->postJson("/api/masters/designations/{$des->public_id}/rounds/{$r1->json('id')}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);

        // Edit round 2
        $this->putJson("/api/masters/designations/{$des->public_id}/rounds/{$r2->json('id')}", [
            'round_name' => 'CEO Final Review',
        ])->assertOk()->assertJsonPath('round_name', 'CEO Final Review');
    }

    public function test_call_outcomes_crud_and_referenced_record_protection(): void
    {
        $admin = $this->makeUser('admin-md');
        $this->actingAs($admin);

        // Create unreferenced outcome
        $custom = $this->postJson('/api/masters/outcomes', [
            'code' => 'DOC_PENDING',
            'label' => 'Documents pending',
            'connected' => true,
            'followup' => true,
            'stage_action' => 'callback',
        ])->assertStatus(201);

        $customId = $custom->json('id');

        // Unreferenced outcome can be deleted
        $this->deleteJson("/api/masters/outcomes/{$customId}")->assertOk();

        // Reference an existing seeded outcome in call_logs
        $des = Designation::query()->firstOrFail();
        $cand = Candidate::query()->create([
            'name' => 'Call Cand',
            'mobile_raw' => '+919845008888',
            'mobile_normalized' => '+919845008888',
            'designation_id' => $des->id,
            'stage' => 'NEW',
            'is_active' => true,
        ]);
        $outcome = CallOutcome::query()->where('code', 'CONNECTED')->firstOrFail();

        CallLog::query()->create([
            'candidate_id' => $cand->id,
            'outcome_id' => $outcome->id,
            'attempt_no' => 1,
            'remarks' => 'Spoke to candidate',
            'logged_by_user_id' => $admin->id,
        ]);

        // Modifying code or stage_action of referenced outcome returns 409 Conflict
        $this->putJson("/api/masters/outcomes/{$outcome->id}", [
            'code' => 'CONNECTED',
            'label' => 'Connected — updated',
            'connected' => true,
            'followup' => false,
            'stage_action' => 'hold',
        ])->assertStatus(409);

        // Deleting referenced outcome returns 409 Conflict
        $this->deleteJson("/api/masters/outcomes/{$outcome->id}")->assertStatus(409);

        // Safe label update and active toggle succeed
        $this->putJson("/api/masters/outcomes/{$outcome->id}", [
            'code' => 'CONNECTED',
            'label' => 'Connected — interested (verified)',
            'connected' => true,
            'followup' => false,
            'stage_action' => 'advance',
        ])->assertOk()->assertJsonPath('is_referenced', true);

        $this->postJson("/api/masters/outcomes/{$outcome->id}/toggle-active")
            ->assertOk()
            ->assertJsonPath('is_active', false);
    }
}
