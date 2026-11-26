<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Designation;
use App\Models\DesignationCriterion;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8InterviewsTest extends TestCase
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

    public function test_interview_scheduling_clash_detection_reschedule_and_panel_scoping(): void
    {
        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $panel1 = $this->makeUser('interviewer-panel', 'Panel One');
        $panel2 = $this->makeUser('interviewer-panel', 'Panel Two');
        $des = Designation::query()->where('name', 'GroupCFO')->firstOrFail();
        $otherDes = Designation::query()->where('name', 'TeleCaller')->firstOrFail();

        $round1 = DesignationRound::query()->create([
            'designation_id' => $des->id,
            'round_name' => 'Finance Panel',
            'round_order' => 1,
            'is_deciding' => true,
            'is_ceo_final' => false,
        ]);
        $otherRound = DesignationRound::query()->create([
            'designation_id' => $otherDes->id,
            'round_name' => 'TeleCaller Round',
            'round_order' => 1,
            'is_deciding' => true,
        ]);

        $cand1 = Candidate::query()->create([
            'name' => 'CFO Candidate 1',
            'mobile_raw' => '+919845003001',
            'mobile_normalized' => '+919845003001',
            'designation_id' => $des->id,
            'stage' => 'CALL_DONE',
            'is_active' => true,
        ]);
        $cand2 = Candidate::query()->create([
            'name' => 'CFO Candidate 2',
            'mobile_raw' => '+919845003002',
            'mobile_normalized' => '+919845003002',
            'designation_id' => $des->id,
            'stage' => 'CALL_DONE',
            'is_active' => true,
        ]);

        $this->actingAs($hr);

        // Round from another designation is rejected (422)
        $this->postJson('/api/interviews', [
            'candidate_id' => $cand1->public_id,
            'designation_round_id' => $otherRound->id,
            'scheduled_at' => '2026-12-01T11:00:00+05:30',
            'mode' => 'Google Meet',
            'panel' => [$panel1->public_id],
        ])->assertStatus(422);

        // Schedule valid interview
        $itv = $this->postJson('/api/interviews', [
            'candidate_id' => $cand1->public_id,
            'designation_round_id' => $round1->id,
            'scheduled_at' => '2026-12-01T11:00:00+05:30',
            'mode' => 'Google Meet',
            'panel' => [$panel1->public_id],
        ])->assertStatus(201);

        $itvId = $itv->json('id');
        $this->assertSame('INTERVIEW', $cand1->fresh()->stage);

        // Clash detection within 60 mins returns non-blocking warning
        $clash = $this->postJson('/api/interviews/check-clash', [
            'panel' => [$panel1->public_id],
            'scheduled_at' => '2026-12-01T11:30:00+05:30',
        ])->assertOk();
        $this->assertCount(1, $clash->json('clashes'));

        // Panel scoping (INT-8): panel1 sees it, panel2 gets 403
        $this->actingAs($panel1);
        $this->getJson('/api/interviews')->assertOk()->assertJsonPath('count', 1);
        $this->getJson("/api/interviews/{$itvId}")->assertOk();

        $this->actingAs($panel2);
        $this->getJson('/api/interviews')->assertOk()->assertJsonPath('count', 0);
        $this->getJson("/api/interviews/{$itvId}")->assertStatus(403);

        // Reschedule preserves original (INT-7)
        $this->actingAs($hr);
        $newItv = $this->postJson("/api/interviews/{$itvId}/reschedule", [
            'scheduled_at' => '2026-12-02T14:00:00+05:30',
            'mode' => 'Office — Jayanagar',
            'reason' => 'Panel requested slot change',
        ])->assertStatus(201);

        $this->assertSame('Rescheduled', Interview::query()->where('public_id', $itvId)->value('status'));
        $this->assertSame($itvId, $newItv->json('rescheduled_from'));
    }

    public function test_feedback_submission_one_time_lock_and_ceo_final_lock(): void
    {
        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $panel = $this->makeUser('interviewer-panel', 'Panel Member');
        $ceo = $this->makeUser('ceo', 'CEO (Oraiyan Groups)');
        $des = Designation::query()->where('name', 'GroupCFO')->firstOrFail();

        $crit = DesignationCriterion::query()->create([
            'designation_id' => $des->id,
            'criterion' => 'Treasury Ownership',
            'weight' => 50,
            'sort_order' => 1,
        ]);

        $decidingRound = DesignationRound::query()->create([
            'designation_id' => $des->id,
            'round_name' => 'Panel Round',
            'round_order' => 1,
            'is_deciding' => true,
            'is_ceo_final' => false,
        ]);
        $ceoRound = DesignationRound::query()->create([
            'designation_id' => $des->id,
            'round_name' => 'CEO Final',
            'round_order' => 2,
            'is_deciding' => false,
            'is_ceo_final' => true,
        ]);

        $cand = Candidate::query()->create([
            'name' => 'Senior CFO',
            'mobile_raw' => '+919845003099',
            'mobile_normalized' => '+919845003099',
            'designation_id' => $des->id,
            'stage' => 'CALL_DONE',
            'is_active' => true,
        ]);

        $this->actingAs($hr);
        $itv1 = $this->postJson('/api/interviews', [
            'candidate_id' => $cand->public_id,
            'designation_round_id' => $decidingRound->id,
            'scheduled_at' => '2026-12-03T11:00:00+05:30',
            'mode' => 'Google Meet',
            'panel' => [$panel->public_id],
        ])->assertStatus(201)->json('id');

        // Panel submits PASS feedback with 1-5 score
        $this->actingAs($panel);
        $this->postJson("/api/interviews/{$itv1}/feedback", [
            'verdict' => 'PASS',
            'notes' => 'Strong treasury leadership.',
            'scores' => [['designation_criterion_id' => $crit->id, 'score' => 5]],
        ])->assertStatus(201)->assertJsonPath('verdict', 'PASS');

        // Resubmission blocked (INT-6 -> 409)
        $this->postJson("/api/interviews/{$itv1}/feedback", [
            'verdict' => 'HOLD',
        ])->assertStatus(409);

        // CEO Final Round cannot be scored by non-CEO (INT-4 -> 403)
        $this->actingAs($hr);
        $itv2 = $this->postJson('/api/interviews', [
            'candidate_id' => $cand->public_id,
            'designation_round_id' => $ceoRound->id,
            'scheduled_at' => '2026-12-04T15:00:00+05:30',
            'mode' => 'Office — Jayanagar',
            'panel' => [$panel->public_id, $ceo->public_id],
        ])->assertStatus(201)->json('id');

        $this->actingAs($panel);
        $this->postJson("/api/interviews/{$itv2}/feedback", [
            'verdict' => 'PASS',
        ])->assertStatus(403);

        $this->actingAs($ceo);
        $this->postJson("/api/interviews/{$itv2}/feedback", [
            'verdict' => 'PASS',
            'notes' => 'Approved by CEO.',
        ])->assertStatus(201);
    }
}
