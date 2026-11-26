<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CallLog;
use App\Models\CallOutcome;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\DesignationRound;
use App\Models\Interview;
use App\Models\InterviewFeedback;
use App\Models\Offer;
use App\Models\Resume;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase12DashboardTest extends TestCase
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

    public function test_dashboard_aggregations_filters_worklist_and_csv_export(): void
    {
        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $rec = $this->makeUser('recruiter-caller', 'Caller One');
        $panel = $this->makeUser('interviewer-panel', 'Panelist');

        $des = Designation::query()->where('name', 'GroupCFO')->firstOrFail();
        $round = DesignationRound::query()->create([
            'designation_id' => $des->id,
            'round_name' => 'Panel Round',
            'round_order' => 1,
            'is_deciding' => true,
        ]);

        $c1 = Candidate::query()->create([
            'name' => 'Active Assigned',
            'mobile_raw' => '+919845006001',
            'mobile_normalized' => '+919845006001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $rec->id,
            'next_followup_date' => now()->toDateString(),
            'call_attempts' => 1,
            'is_active' => true,
        ]);

        Candidate::query()->create([
            'name' => 'Inactive Dup',
            'mobile_raw' => '+919845006001',
            'mobile_normalized' => '+919845006001',
            'designation_id' => $des->id,
            'stage' => 'SOURCED',
            'is_active' => false,
        ]);

        $outcome = CallOutcome::query()->where('code', 'CONNECTED')->firstOrFail();
        CallLog::query()->create([
            'candidate_id' => $c1->id,
            'outcome_id' => $outcome->id,
            'attempt_no' => 1,
            'logged_by_user_id' => $rec->id,
            'logged_at' => now(),
        ]);

        $itv = Interview::query()->create([
            'candidate_id' => $c1->id,
            'designation_round_id' => $round->id,
            'scheduled_at' => now(),
            'mode' => 'Google Meet',
            'status' => 'Completed',
            'created_by_user_id' => $hr->id,
        ]);
        InterviewFeedback::query()->create([
            'interview_id' => $itv->id,
            'panel_user_id' => $panel->id,
            'verdict' => 'PASS',
            'submitted_at' => now(),
        ]);

        Offer::query()->create([
            'candidate_id' => $c1->id,
            'proposal_version' => 1,
            'proposed_ctc' => 2500000,
            'proposed_by_user_id' => $hr->id,
            'status' => 'Pending MD Approval',
        ]);

        Resume::query()->create([
            'candidate_id' => $c1->id,
            'version' => 1,
            'original_filename' => 'cv.pdf',
            'storage_filename' => 'cv.pdf',
            'storage_path' => 'resumes/cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 2048,
            'uploaded_by_user_id' => $rec->id,
            'uploaded_at' => now(),
        ]);

        // Caller lacks can_view_reports -> 403 on dashboard, 200 on worklist
        $this->actingAs($rec);
        $this->getJson('/api/dashboard')->assertStatus(403);
        $this->getJson('/api/worklist')->assertOk()->assertJsonPath('mine', 1);

        // HR Manager sees accurate non-duplicated aggregations
        $this->actingAs($hr);
        $dash = $this->getJson('/api/dashboard')->assertOk();
        $this->assertSame(2, $dash->json('summary.total_candidates'));
        $this->assertSame(1, $dash->json('summary.active_candidates'));
        $this->assertSame(1, $dash->json('summary.inactive_candidates'));
        $this->assertSame(1, $dash->json('summary.calls_in_range'));
        $this->assertSame(1, $dash->json('summary.todays_callbacks'));
        $this->assertSame(1, $dash->json('summary.interview_results.PASS'));
        $this->assertSame(1, $dash->json('summary.offers_pending'));
        $this->assertSame(1, $dash->json('summary.resumes_uploaded'));

        // Filter by designation
        $filtered = $this->getJson("/api/dashboard?designation={$des->public_id}")->assertOk();
        $this->assertCount(1, $filtered->json('by_designation'));

        // Export CSV & verify AuditLog
        $this->get('/api/dashboard/export')->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', 'REPORT_EXPORTED')->exists());
    }
}
