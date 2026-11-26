<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase15To17EndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function makeAdmin(): User
    {
        $role = Role::query()->where('slug', 'admin-md')->firstOrFail();

        return User::query()->create([
            'username' => 'e2e.admin',
            'name' => 'E2E Admin MD',
            'password' => 'AdminStrong#2026',
            'role_id' => $role->id,
            'is_active' => true,
            'force_password_change' => false,
        ]);
    }

    public function test_blade_pages_enforce_auth_and_boot_with_real_api_config(): void
    {
        $this->get('/work')->assertRedirect('/login');
        $this->get('/login')->assertOk();

        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        foreach (['/work', '/dashboard', '/candidates', '/candidates/create', '/candidates/import', '/assignments', '/calls/queue', '/interviews', '/offers', '/resumes', '/users', '/masters', '/audit'] as $uri) {
            $res = $this->get($uri)->assertOk();
            $res->assertSee('useMock: false', false);
            $res->assertSee('e2e.admin', false);
            $res->assertSee('E2E Admin MD · Admin / MD', false);
            $res->assertSee('id="sidebar-account"', false);
            $res->assertSee('/password/change', false);
            $res->assertSee('data-act="sidebar-logout"', false);
            $res->assertDontSee('Sign in / Switch', false);
            $res->assertDontSee('AdminStrong#2026', false);
        }

        $admin->update(['is_active' => false]);
        $this->get('/users')->assertStatus(401);
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_complete_eighteen_step_recruitment_lifecycle(): void
    {
        Storage::fake('local');
        $admin = $this->makeAdmin();

        // 1. Admin login
        $this->postJson('/api/auth/login', [
            'username' => 'e2e.admin',
            'password' => 'AdminStrong#2026',
        ])->assertOk();

        // 2. Create HR, Caller, Panelist, CEO users
        $hrRes = $this->postJson('/api/users', [
            'username' => 'e2e.hr',
            'name' => 'E2E HR',
            'role' => 'hr-manager',
            'password' => 'HrStrongPass#2026',
            'password_confirmation' => 'HrStrongPass#2026',
        ])->assertStatus(201);
        $callerRes = $this->postJson('/api/users', [
            'username' => 'e2e.caller',
            'name' => 'E2E Caller',
            'role' => 'recruiter-caller',
            'password' => 'CallerPass#2026',
            'password_confirmation' => 'CallerPass#2026',
        ])->assertStatus(201);
        $panelRes = $this->postJson('/api/users', [
            'username' => 'e2e.panel',
            'name' => 'E2E Panel',
            'role' => 'interviewer-panel',
            'password' => 'PanelPass#2026',
            'password_confirmation' => 'PanelPass#2026',
        ])->assertStatus(201);
        $ceoRes = $this->postJson('/api/users', [
            'username' => 'e2e.ceo',
            'name' => 'E2E CEO',
            'role' => 'ceo',
            'password' => 'CeoStrongPass#2026',
            'password_confirmation' => 'CeoStrongPass#2026',
        ])->assertStatus(201);

        // Clear forced password change for E2E actors
        User::query()->whereIn('public_id', [
            $hrRes->json('id'),
            $callerRes->json('id'),
            $panelRes->json('id'),
            $ceoRes->json('id'),
        ])->update(['force_password_change' => false]);

        $hr = User::query()->where('public_id', $hrRes->json('id'))->firstOrFail();
        $caller = User::query()->where('public_id', $callerRes->json('id'))->firstOrFail();
        $panel = User::query()->where('public_id', $panelRes->json('id'))->firstOrFail();
        $ceo = User::query()->where('public_id', $ceoRes->json('id'))->firstOrFail();

        // 3. Verify role capabilities update
        $this->putJson('/api/roles/hr-manager/capabilities', [
            'capabilities' => [
                'can_view_all_candidates',
                'can_import_candidates',
                'can_assign_candidates',
                'can_log_calls',
                'can_schedule_interviews',
                'can_propose_offer',
                'can_view_reports',
                'can_upload_resume',
            ],
        ])->assertOk();

        // 4. Configure designation, criteria, rounds & call outcome
        $des = $this->postJson('/api/masters/designations', [
            'name' => 'E2EDirector',
            'requires_ceo_final' => true,
            'interview_probe' => 'Strategic P&L leadership',
        ])->assertStatus(201);
        $desId = $des->json('id');

        $crit = $this->postJson("/api/masters/designations/{$desId}/criteria", [
            'criterion' => 'Strategy',
            'weight' => 50,
            'sort_order' => 1,
        ])->assertStatus(201);

        $r1 = $this->postJson("/api/masters/designations/{$desId}/rounds", [
            'round_name' => 'Panel Evaluation',
            'round_order' => 1,
            'is_deciding' => true,
            'is_ceo_final' => false,
        ])->assertStatus(201);

        $r2 = $this->postJson("/api/masters/designations/{$desId}/rounds", [
            'round_name' => 'CEO Final',
            'round_order' => 2,
            'is_deciding' => false,
            'is_ceo_final' => true,
        ])->assertStatus(201);

        // 5. HR creates candidate + 6. Bulk import
        $this->actingAs($hr);
        $cand = $this->postJson('/api/candidates', [
            'name' => 'E2E Candidate',
            'phone' => '9845090001',
            'country_code' => '+91',
            'd' => $desId,
            'stage' => 'SCREENED',
        ])->assertStatus(201);
        $cid = $cand->json('id');

        $dry = $this->postJson('/api/candidates/import/dry-run', [
            'file_name' => 'e2e.csv',
            'country_code' => '+91',
            'rows' => [['name' => 'Imported Cand', 'phone' => '9845090002', 'designation' => 'e2edirector']],
        ])->assertOk();
        $this->postJson('/api/candidates/import/confirm', ['batch_id' => $dry->json('batch_id')])->assertOk();

        // 7. Assign candidate to caller
        $this->postJson('/api/assignments', [
            'candidate_ids' => [$cid],
            'callers' => [$caller->public_id],
            'mode' => 'individual',
        ])->assertOk();

        // 8-9. Caller processes call queue & logs callback + connected call
        $this->actingAs($caller);
        $this->getJson('/api/calls/queue?mine=1')->assertOk()->assertJsonPath('count', 1);
        $this->postJson("/api/candidates/{$cid}/calls", [
            'outcome' => 'CALLBACK',
            'next_call_date' => now()->addDay()->toDateString(),
        ])->assertStatus(201);
        $this->postJson("/api/candidates/{$cid}/calls", [
            'outcome' => 'CONNECTED',
            'notes' => 'Ready for interview',
        ])->assertStatus(201)->assertJsonPath('stage', 'CALL_DONE');

        // 10-12. Schedule deciding interview & CEO final, submit PASS verdicts
        $this->actingAs($hr);
        $itv1 = $this->postJson('/api/interviews', [
            'candidate_id' => $cid,
            'designation_round_id' => $r1->json('id'),
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'mode' => 'Google Meet',
            'panel' => [$panel->public_id],
        ])->assertStatus(201)->json('id');

        $this->actingAs($panel);
        $this->postJson("/api/interviews/{$itv1}/feedback", [
            'verdict' => 'PASS',
            'scores' => [['designation_criterion_id' => $crit->json('id'), 'score' => 5]],
        ])->assertStatus(201);

        $this->actingAs($hr);
        $itv2 = $this->postJson('/api/interviews', [
            'candidate_id' => $cid,
            'designation_round_id' => $r2->json('id'),
            'scheduled_at' => now()->addDays(2)->toIso8601String(),
            'mode' => 'Office — Jayanagar',
            'panel' => [$ceo->public_id],
        ])->assertStatus(201)->json('id');

        $this->actingAs($ceo);
        $this->postJson("/api/interviews/{$itv2}/feedback", ['verdict' => 'PASS'])->assertStatus(201);

        // 13-15. Offer eligibility, v1 reject, v2 approve
        $this->actingAs($hr);
        $this->getJson("/api/candidates/{$cid}/offer-eligibility")->assertOk()->assertJsonPath('eligible', true);
        $v1 = $this->postJson('/api/offers', ['candidate_id' => $cid, 'proposed_ctc' => 3200000])->assertStatus(201)->json('id');

        $this->actingAs($admin);
        $this->postJson("/api/offers/{$v1}/decision", ['decision' => 'Rejected'])->assertOk();

        $this->actingAs($hr);
        $v2 = $this->postJson('/api/offers', ['candidate_id' => $cid, 'proposed_ctc' => 2900000])->assertStatus(201)->json('id');

        $this->actingAs($admin);
        $this->postJson("/api/offers/{$v2}/decision", ['decision' => 'Approved'])->assertOk();

        // 16. Resume upload & authorized download
        $this->actingAs($caller);
        $res = $this->post('/api/resumes', [
            'candidate_id' => $cid,
            'resume_file' => UploadedFile::fake()->create('e2e.pdf', 150, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $this->get('/api/resumes/download/' . $res->json('id'))->assertOk();

        // 17-18. Dashboard, export & audit logs
        $this->actingAs($admin);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.offers_approved', 1);
        $this->get('/api/dashboard/export')->assertOk();
        $this->getJson('/api/audit')->assertOk();
    }
}
