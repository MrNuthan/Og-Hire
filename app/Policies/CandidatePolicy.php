<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;

class CandidatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCapability('can_view_all_candidates')
            || $user->hasCapability('can_log_calls')
            || $user->hasCapability('can_assign_candidates');
    }

    public function view(User $user, Candidate $candidate): bool
    {
        if ($user->hasCapability('can_view_all_candidates')) {
            return true;
        }

        return $candidate->assigned_to_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasCapability('can_view_all_candidates')
            || $user->hasCapability('can_import_candidates');
    }

    public function update(User $user, Candidate $candidate): bool
    {
        return $user->hasCapability('can_view_all_candidates');
    }

    public function logCall(User $user, Candidate $candidate): bool
    {
        if (!$user->hasCapability('can_log_calls')) {
            return false;
        }

        return $user->hasCapability('can_view_all_candidates')
            || $candidate->assigned_to_user_id === $user->id;
    }
}
