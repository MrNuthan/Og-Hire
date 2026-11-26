<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7CallsTest extends TestCase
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

    public function test_call_queue_priority_ordering_and_missing_mobile_exclusion(): void
    {
        $rec1 = $this->makeUser('recruiter-caller', 'Caller A');
        $rec2 = $this->makeUser('recruiter-caller', 'Caller B');
        $hr = $this->makeUser('hr-manager', 'HR Lead');
        $des = Designation::query()->firstOrFail();

        $oldest = Candidate::query()->create([
            'name' => 'Oldest Contacted',
            'mobile_raw' => '+919845001001',
            'mobile_normalized' => '+919845001001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $rec1->id,
            'call_attempts' => 1,
            'last_called_at' => now()->subDays(5),
            'is_active' => true,
        ]);

        $neverCalled = Candidate::query()->create([
            'name' => 'Never Called',
            'mobile_raw' => '+919845001002',
            'mobile_normalized' => '+919845001002',
            'designation_id' => $des->id,
            'stage' => 'SOURCED',
            'assigned_to_user_id' => $rec1->id,
            'call_attempts' => 0,
            'is_active' => true,
        ]);

        $overdue = Candidate::query()->create([
            'name' => 'Overdue Callback',
            'mobile_raw' => '+919845001003',
            'mobile_normalized' => '+919845001003',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $rec1->id,
            'call_attempts' => 2,
            'last_called_at' => now()->subDays(2),
            'next_followup_date' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        // Missing mobile must be excluded and counted
        Candidate::query()->create([
            'name' => 'Missing Mobile',
            'has_missing_mobile' => true,
            'designation_id' => $des->id,
            'stage' => 'SOURCED',
            'assigned_to_user_id' => $rec1->id,
            'is_active' => true,
        ]);

        // Other caller's candidate
        Candidate::query()->create([
            'name' => 'Caller B Cand',
            'mobile_raw' => '+919845001004',
            'mobile_normalized' => '+919845001004',
            'designation_id' => $des->id,
            'stage' => 'SOURCED',
            'assigned_to_user_id' => $rec2->id,
            'is_active' => true,
        ]);

        $this->actingAs($rec1);
        $q = $this->getJson('/api/calls/queue?mine=1')->assertOk();

        $this->assertSame(3, $q->json('count'));
        $this->assertSame(1, $q->json('excluded_missing_mobile'));
        $this->assertSame($overdue->public_id, $q->json('results.0.id'));
        $this->assertSame($neverCalled->public_id, $q->json('results.1.id'));
        $this->assertSame($oldest->public_id, $q->json('results.2.id'));

        $this->actingAs($hr);
        $all = $this->getJson('/api/calls/queue')->assertOk();
        $this->assertSame(4, $all->json('count'));
    }

    public function test_append_only_call_logging_validation_stage_transition_and_scoping(): void
    {
        $rec1 = $this->makeUser('recruiter-caller', 'Caller A');
        $rec2 = $this->makeUser('recruiter-caller', 'Caller B');
        $des = Designation::query()->firstOrFail();

        $cand = Candidate::query()->create([
            'name' => 'Call Target',
            'mobile_raw' => '+919845002001',
            'mobile_normalized' => '+919845002001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $rec1->id,
            'is_active' => true,
        ]);

        // Unassigned caller blocked (403)
        $this->actingAs($rec2);
        $this->postJson("/api/candidates/{$cand->public_id}/calls", [
            'outcome' => 'CONNECTED',
        ])->assertStatus(403);

        // Assigned caller: CALLBACK without next_call_date rejected (422)
        $this->actingAs($rec1);
        $this->postJson("/api/candidates/{$cand->public_id}/calls", [
            'outcome' => 'CALLBACK',
            'notes' => 'Asked to call tomorrow',
        ])->assertStatus(422);

        // Valid CALLBACK
        $this->postJson("/api/candidates/{$cand->public_id}/calls", [
            'outcome' => 'CALLBACK',
            'notes' => 'Call tomorrow at 11 AM',
            'next_call_date' => now()->addDay()->toDateString(),
        ])->assertStatus(201)
            ->assertJsonPath('attempt_no', 1)
            ->assertJsonPath('stage', 'SCREENED');

        // Valid CONNECTED advances SCREENED -> CALL_DONE and updates CTC/notice
        $this->postJson("/api/candidates/{$cand->public_id}/calls", [
            'outcome' => 'CONNECTED',
            'notes' => 'Interested, confirmed notice period.',
            'current_ctc' => 1200000,
            'expected_ctc' => 1500000,
            'notice_period_days' => 30,
        ])->assertStatus(201)
            ->assertJsonPath('attempt_no', 2)
            ->assertJsonPath('stage', 'CALL_DONE');

        $cand->refresh();
        $this->assertSame(2, $cand->call_attempts);
        $this->assertSame('CALL_DONE', $cand->stage);
        $this->assertSame(2, CallLog::query()->where('candidate_id', $cand->id)->count());
    }
}
