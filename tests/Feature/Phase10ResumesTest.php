<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Designation;
use App\Models\Resume;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase10ResumesTest extends TestCase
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

    public function test_resume_upload_versioning_validation_private_storage_and_authorized_download(): void
    {
        Storage::fake('local');

        $hr = $this->makeUser('hr-manager', 'HR Manager');
        $rec1 = $this->makeUser('recruiter-caller', 'Assigned Caller');
        $rec2 = $this->makeUser('recruiter-caller', 'Other Caller');
        $des = Designation::query()->firstOrFail();

        $cand = Candidate::query()->create([
            'name' => 'Resume Candidate',
            'mobile_raw' => '+919845005001',
            'mobile_normalized' => '+919845005001',
            'designation_id' => $des->id,
            'stage' => 'SCREENED',
            'assigned_to_user_id' => $rec1->id,
            'is_active' => true,
        ]);

        // Unassigned caller cannot upload (403)
        $this->actingAs($rec2);
        $this->post('/api/resumes', [
            'candidate_id' => $cand->public_id,
            'resume_file' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(403);

        // Assigned caller uploads v1 (PDF)
        $this->actingAs($rec1);
        $v1 = $this->post('/api/resumes', [
            'candidate_id' => $cand->public_id,
            'resume_file' => UploadedFile::fake()->create('resume_v1.pdf', 500, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertSame(1, $v1->json('version'));
        $v1Model = Resume::query()->where('public_id', $v1->json('id'))->firstOrFail();
        Storage::disk('local')->assertExists($v1Model->storage_path);

        // Disallowed file type rejected (422)
        $this->post('/api/resumes', [
            'candidate_id' => $cand->public_id,
            'resume_file' => UploadedFile::fake()->create('malware.exe', 100),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Oversized (>10 MB = 10240 KB) rejected (422)
        $this->post('/api/resumes', [
            'candidate_id' => $cand->public_id,
            'resume_file' => UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // HR uploads v2 (DOCX)
        $this->actingAs($hr);
        $v2 = $this->post('/api/resumes', [
            'candidate_id' => $cand->public_id,
            'resume_file' => UploadedFile::fake()->create('resume_v2.docx', 300, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertSame(2, $v2->json('version'));

        // Unassigned caller blocked from download (403)
        $this->actingAs($rec2);
        $this->get("/api/resumes/download/{$v1Model->public_id}", ['Accept' => 'application/json'])->assertStatus(403);

        // Assigned caller and HR can download (200)
        $this->actingAs($rec1);
        $this->get("/api/resumes/download/{$v1Model->public_id}")->assertOk();

        $this->actingAs($hr);
        $this->get("/api/resumes/download/{$v1Model->public_id}")->assertOk();
    }
}
