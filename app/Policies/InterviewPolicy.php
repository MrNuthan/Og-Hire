<?php

namespace App\Policies;

use App\Models\Interview;
use App\Models\User;

class InterviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCapability('can_view_all_candidates')
            || $user->hasCapability('can_schedule_interviews')
            || $user->hasCapability('can_submit_feedback');
    }

    public function view(User $user, Interview $interview): bool
    {
        if ($user->hasCapability('can_view_all_candidates') || $user->hasCapability('can_schedule_interviews')) {
            return true;
        }

        return $interview->panelMembers()->where('users.id', $user->id)->exists();
    }

    public function schedule(User $user): bool
    {
        return $user->hasCapability('can_schedule_interviews');
    }

    public function submitFeedback(User $user, Interview $interview): bool
    {
        if (!$user->hasCapability('can_submit_feedback')) {
            return false;
        }

        return $interview->panelMembers()->where('users.id', $user->id)->exists();
    }
}
