<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Designation;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\InterviewFeedback;
use App\Models\Offer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9OffersTest extends TestCase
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

    public function test_offer_eligibility_ceo_final_gate_md_decision_and_rejected_reproposal(): void
    {
        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $md = $this->makeUser('admin-md', 'Managing Director');
        $panel = $this->makeUser('interviewer-panel', 'Panelist');
        $ceo = $this->makeUser('ceo', 'CEO');

        $des = Designation::query()->where('name', 'GroupCFO')->firstOrFail(); // requires_ceo_final = true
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
            'name' => 'Offer Candidate',
            'mobile_raw' => '+919845004001',
            'mobile_normalized' => '+919845004001',
            'designation_id' => $des->id,
            'stage' => 'INTERVIEW',
            'is_active' => true,
        ]);

        $this->actingAs($hr);

        // Blocked before passing deciding & CEO final rounds
        $elig1 = $this->getJson("/api/candidates/{$cand->public_id}/offer-eligibility")->assertOk();
        $this->assertFalse($elig1->json('eligible'));

        $this->postJson('/api/offers', [
            'candidate_id' => $cand->public_id,
            'proposed_ctc' => 2400000,
        ])->assertStatus(422);

        // Pass deciding round, still blocked without CEO final
        $itv1 = Interview::query()->create([
            'candidate_id' => $cand->id,
            'designation_round_id' => $decidingRound->id,
            'scheduled_at' => now()->subDay(),
            'mode' => 'Google Meet',
            'status' => 'Completed',
            'created_by_user_id' => $hr->id,
        ]);
        InterviewFeedback::query()->create([
            'interview_id' => $itv1->id,
            'panel_user_id' => $panel->id,
            'verdict' => 'PASS',
        ]);

        $elig2 = $this->getJson("/api/candidates/{$cand->public_id}/offer-eligibility")->assertOk();
        $this->assertFalse($elig2->json('eligible'));

        // Pass CEO final round -> now eligible
        $itv2 = Interview::query()->create([
            'candidate_id' => $cand->id,
            'designation_round_id' => $ceoRound->id,
            'scheduled_at' => now()->subHours(5),
            'mode' => 'Office — Jayanagar',
            'status' => 'Completed',
            'created_by_user_id' => $hr->id,
        ]);
        InterviewFeedback::query()->create([
            'interview_id' => $itv2->id,
            'panel_user_id' => $ceo->id,
            'verdict' => 'PASS',
        ]);

        $this->getJson("/api/candidates/{$cand->public_id}/offer-eligibility")
            ->assertOk()
            ->assertJsonPath('eligible', true);

        // HR proposes offer v1
        $v1 = $this->postJson('/api/offers', [
            'candidate_id' => $cand->public_id,
            'proposed_ctc' => 3000000,
            'notes' => 'Initial proposal',
        ])->assertStatus(201)
            ->assertJsonPath('proposal_version', 1)
            ->assertJsonPath('status', 'Pending MD Approval');

        $v1Id = $v1->json('id');

        // HR cannot approve/reject (403)
        $this->postJson("/api/offers/{$v1Id}/decision", ['decision' => 'Approved'])->assertStatus(403);

        // MD rejects v1
        $this->actingAs($md);
        $this->postJson("/api/offers/{$v1Id}/decision", [
            'decision' => 'Rejected',
            'notes' => 'Revise CTC downward',
        ])->assertOk()->assertJsonPath('status', 'Rejected');

        // Re-decision on locked offer returns 409
        $this->postJson("/api/offers/{$v1Id}/decision", ['decision' => 'Approved'])->assertStatus(409);

        // HR can re-propose v2 after rejection (§6.5)
        $this->actingAs($hr);
        $v2 = $this->postJson('/api/offers', [
            'candidate_id' => $cand->public_id,
            'proposed_ctc' => 2700000,
            'notes' => 'Revised CTC',
        ])->assertStatus(201)
            ->assertJsonPath('proposal_version', 2);

        $v2Model = Offer::query()->where('public_id', $v2->json('id'))->firstOrFail();
        $this->assertNotNull($v2Model->previous_offer_id);

        // MD approves v2
        $this->actingAs($md);
        $this->postJson("/api/offers/{$v2Model->public_id}/decision", [
            'decision' => 'Approved',
        ])->assertOk()->assertJsonPath('status', 'Approved');
    }
}
