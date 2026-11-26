<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4To6CandidatesTest extends TestCase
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

    public function test_phone_normalization_never_assumes_plus_91_and_enforces_active_uniqueness(): void
    {
        $hr = $this->makeUser('hr-manager');
        $this->actingAs($hr);

        $des = Designation::query()->where('name', 'GroupCFO')->firstOrFail();

        // Bare 10-digit number without country_code MUST be rejected (never silently +91)
        $this->postJson('/api/candidates', [
            'name' => 'No Country Code',
            'phone' => '9845012345',
            'd' => $des->public_id,
        ])->assertStatus(422);

        // Explicit country_code +91 succeeds and normalizes
        $c1 = $this->postJson('/api/candidates', [
            'name' => 'ಅನಿತಾ ರಾವ್',
            'phone' => '9845012345',
            'country_code' => '+91',
            'd' => $des->public_id,
            'stage' => 'SCREENED',
        ])->assertStatus(201);

        $this->assertSame('+919845012345', $c1->json('mobile_normalized'));

        // Duplicate active mobile (even via 0091 prefix) rejected
        $this->postJson('/api/candidates', [
            'name' => 'Duplicate Active',
            'phone' => '00919845012345',
            'd' => $des->public_id,
        ])->assertStatus(422);

        // Missing mobile is allowed and flagged
        $cMissing = $this->postJson('/api/candidates', [
            'name' => 'Missing Mobile',
            'phone' => '',
            'd' => $des->public_id,
        ])->assertStatus(201);

        $this->assertTrue($cMissing->json('has_missing_mobile'));
    }

    public function test_candidate_crud_filtering_scoping_stage_history_and_merge(): void
    {
        $hr = $this->makeUser('hr-manager', 'Deepa HR');
        $rec1 = $this->makeUser('recruiter-caller', 'Meera Caller');
        $rec2 = $this->makeUser('recruiter-caller', 'Arun Caller');
        $des = Designation::query()->where('name', 'UIUXDesigner')->firstOrFail();

        $this->actingAs($hr);

        $primary = $this->postJson('/api/candidates', [
            'name' => 'அருண் குமார்',
            'phone' => '+919900112233',
            'd' => $des->public_id,
            'stage' => 'SOURCED',
        ])->assertStatus(201);

        $primaryId = $primary->json('id');

        // Change stage records stage history
        $this->postJson("/api/candidates/{$primaryId}/stage", [
            'stage' => 'SCREENED',
            'cause' => 'HR resume screening passed',
        ])->assertOk()->assertJsonPath('stage', 'SCREENED');

        $detail = $this->getJson("/api/candidates/{$primaryId}")->assertOk();
        $this->assertCount(2, $detail->json('stage_history'));

        // Assign to rec1 and verify caller scoping
        $primaryModel = Candidate::query()->where('public_id', $primaryId)->firstOrFail();
        $primaryModel->update(['assigned_to_user_id' => $rec1->id]);

        $this->actingAs($rec1);
        $this->getJson('/api/candidates')->assertOk()->assertJsonPath('count', 1);
        $this->getJson("/api/candidates/{$primaryId}")->assertOk();
        $this->postJson('/api/candidates', ['name' => 'Blocked', 'd' => $des->public_id])->assertStatus(403);

        $this->actingAs($rec2);
        $this->getJson('/api/candidates')->assertOk()->assertJsonPath('count', 0);
        $this->getJson("/api/candidates/{$primaryId}")->assertStatus(403);

        // Merge duplicate into primary
        $this->actingAs($hr);
        $dup = $this->postJson('/api/candidates', [
            'name' => 'Arun Duplicate',
            'phone' => '+919900112244',
            'd' => $des->public_id,
            'email' => 'arun.k@example.com',
            'city' => 'Chennai',
        ])->assertStatus(201);

        $dupId = $dup->json('id');
        $mergeRes = $this->postJson("/api/candidates/{$dupId}/merge", [
            'target_candidate_id' => $primaryId,
            'reason' => 'Duplicate profile merged',
        ])->assertOk();

        $this->assertFalse($mergeRes->json('source.is_active'));
        $this->assertSame($primaryId, $mergeRes->json('source.merged_into'));
        $this->assertSame('arun.k@example.com', $mergeRes->json('target.email'));
    }

    public function test_bulk_import_dry_run_loose_matching_and_atomic_commit(): void
    {
        $rec = $this->makeUser('recruiter-caller');
        $this->actingAs($rec);
        $this->postJson('/api/candidates/import/dry-run', ['rows' => [['name' => 'X']]])->assertStatus(403);

        $hr = $this->makeUser('hr-manager');
        $this->actingAs($hr);

        $rows = [
            ['name' => 'ಕಾವ್ಯ ಶೆಟ್ಟಿ', 'phone' => '9845011111', 'designation' => 'BDE RealEstate Sales', 'city' => 'Bengaluru'],
            ['name' => 'Ramesh Iyer', 'phone' => '9845012345', 'designation' => 'group cfo', 'city' => 'Bengaluru'],
            ['name' => 'Ramesh Dup', 'phone' => '9845012345', 'designation' => 'GroupCFO', 'city' => 'Bengaluru'],
            ['name' => 'Meenakshi', 'phone' => '', 'designation' => 'ui ux designer', 'city' => 'Chennai'],
            ['name' => 'Bad Role', 'phone' => '9845099999', 'designation' => 'UnknownRoleXYZ'],
        ];

        // Without country_code, bare numbers are skipped (never silently +91)
        $noCc = $this->postJson('/api/candidates/import/dry-run', [
            'file_name' => 'no-cc.csv',
            'rows' => $rows,
        ])->assertOk();
        $this->assertSame(1, $noCc->json('summary.create')); // only missing-mobile Meenakshi
        $this->assertSame(4, $noCc->json('summary.skipped'));

        // With explicit country_code = +91
        $dry = $this->postJson('/api/candidates/import/dry-run', [
            'file_name' => 'batch.csv',
            'country_code' => '+91',
            'rows' => $rows,
        ])->assertOk();

        $this->assertSame(3, $dry->json('summary.create'));
        $this->assertSame(1, $dry->json('summary.duplicate_inactive'));
        $this->assertSame(1, $dry->json('summary.skipped'));
        $this->assertSame(1, $dry->json('summary.missing_mobile'));

        $batchId = $dry->json('batch_id');

        $commit = $this->postJson('/api/candidates/import/confirm', [
            'batch_id' => $batchId,
        ])->assertOk();

        $this->assertSame(3, $commit->json('created'));
        $this->assertSame(1, $commit->json('inactivated'));
        $this->assertSame(1, $commit->json('skipped'));

        // Double commit rejected with 409
        $this->postJson('/api/candidates/import/confirm', [
            'batch_id' => $batchId,
        ])->assertStatus(409);

        $this->getJson('/api/candidates/import/batches')
            ->assertOk()
            ->assertJsonPath('batches.0.status', 'committed');
    }

    public function test_candidate_assignment_round_robin_fifty_across_three_callers(): void
    {
        $rec1 = $this->makeUser('recruiter-caller', 'Caller One');
        $rec2 = $this->makeUser('recruiter-caller', 'Caller Two');
        $rec3 = $this->makeUser('recruiter-caller', 'Caller Three');
        $hr = $this->makeUser('hr-manager', 'Deepa HR');

        // Non-assigner blocked
        $this->actingAs($rec1);
        $this->getJson('/api/assignments')->assertStatus(403);

        $this->actingAs($hr);
        $des = Designation::query()->where('name', 'TeleCaller')->firstOrFail();

        $ids = [];
        for ($i = 1; $i <= 50; $i++) {
            $c = Candidate::query()->create([
                'name' => "Pool Cand {$i}",
                'mobile_raw' => '+91984510' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'mobile_normalized' => '+91984510' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'designation_id' => $des->id,
                'stage' => 'SOURCED',
                'is_active' => true,
            ]);
            $ids[] = $c->public_id;
        }

        $overview = $this->getJson('/api/assignments')->assertOk();
        $this->assertSame(50, $overview->json('unassigned_total'));

        $res = $this->postJson('/api/assignments', [
            'candidate_ids' => $ids,
            'callers' => [$rec1->public_id, $rec2->public_id, $rec3->public_id],
            'mode' => 'round_robin',
        ])->assertOk();

        $this->assertSame(50, $res->json('assigned'));
        $this->assertSame(17, Candidate::query()->where('assigned_to_user_id', $rec1->id)->count());
        $this->assertSame(17, Candidate::query()->where('assigned_to_user_id', $rec2->id)->count());
        $this->assertSame(16, Candidate::query()->where('assigned_to_user_id', $rec3->id)->count());

        $after = $this->getJson('/api/assignments')->assertOk();
        $this->assertSame(0, $after->json('unassigned_total'));
        $this->assertNotEmpty($after->json('reassignments'));
    }
}
