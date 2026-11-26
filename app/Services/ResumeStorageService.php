<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResumeStorageService
{
    public function findByIdentifier(string|int $identifier): Resume
    {
        return Resume::query()
            ->where('public_id', (string) $identifier)
            ->when(is_numeric($identifier), fn ($q) => $q->orWhere('id', (int) $identifier))
            ->firstOrFail();
    }

    public function list(User $actor, ?string $candidatePublicId = null): array
    {
        $query = Resume::query()
            ->with(['candidate.designation', 'uploadedBy'])
            ->orderByDesc('id');

        if (!$actor->hasCapability('can_view_all_candidates')) {
            $query->whereHas('candidate', fn ($q) => $q->where('assigned_to_user_id', $actor->id));
        }

        if ($candidatePublicId !== null && $candidatePublicId !== '') {
            $query->whereHas('candidate', function ($q) use ($candidatePublicId): void {
                $q->where('public_id', $candidatePublicId)
                    ->when(is_numeric($candidatePublicId), fn ($q2) => $q2->orWhere('id', (int) $candidatePublicId));
            });
        }

        $results = $query->get()->map(fn (Resume $r) => $this->formatResume($r))->values();

        return [
            'count' => $results->count(),
            'results' => $results,
        ];
    }

    public function store(User $actor, Candidate $candidate, UploadedFile $file): Resume
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['pdf', 'docx'], true)) {
            throw ValidationException::withMessages([
                'resume_file' => ['Only PDF and DOCX files are allowed.'],
            ]);
        }

        $storageFilename = Str::uuid()->toString() . '.' . $ext;
        $directory = 'resumes/' . $candidate->public_id;
        $storagePath = $file->storeAs($directory, $storageFilename, 'local');

        return DB::transaction(function () use ($actor, $candidate, $file, $storageFilename, $storagePath): Resume {
            Candidate::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

            $nextVersion = ((int) Resume::query()->where('candidate_id', $candidate->id)->max('version')) + 1;

            $resume = Resume::query()->create([
                'candidate_id' => $candidate->id,
                'version' => $nextVersion,
                'original_filename' => $file->getClientOriginalName(),
                'storage_filename' => $storageFilename,
                'storage_path' => $storagePath,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size_bytes' => (int) $file->getSize(),
                'uploaded_by_user_id' => $actor->id,
                'uploaded_at' => now(),
            ]);

            return $resume->load(['candidate', 'uploadedBy']);
        });
    }

    public function getDiskPath(Resume $resume): string
    {
        if (!Storage::disk('local')->exists($resume->storage_path)) {
            abort(404, 'Resume file not found in private storage.');
        }

        return Storage::disk('local')->path($resume->storage_path);
    }

    public function formatResume(Resume $r): array
    {
        return [
            'id' => $r->public_id,
            'cid' => $r->candidate?->public_id,
            'candidate_name' => $r->candidate?->name,
            'version' => (int) $r->version,
            'file_name' => $r->original_filename,
            'mime_type' => $r->mime_type,
            'size_kb' => (int) max(1, round($r->file_size_bytes / 1024)),
            'uploaded_by' => $r->uploadedBy?->name,
            'uploaded_at' => $r->uploaded_at?->toIso8601String(),
            'authorized_endpoint' => '/api/resumes/download/' . $r->public_id,
        ];
    }
}
