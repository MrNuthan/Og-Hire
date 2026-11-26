<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\Resume;
use App\Models\User;

class ResumePolicy
{
    public function upload(User $user, Candidate $candidate): bool
    {
        if (!$user->hasCapability('can_upload_resume')) {
            return false;
        }

        return $user->hasCapability('can_view_all_candidates')
            || $candidate->assigned_to_user_id === $user->id;
    }

    public function download(User $user, Resume $resume): bool
    {
        if ($user->hasCapability('can_view_all_candidates')) {
            return true;
        }

        if (!$user->hasCapability('can_upload_resume')) {
            return false;
        }

        return $resume->candidate?->assigned_to_user_id === $user->id;
    }
}
