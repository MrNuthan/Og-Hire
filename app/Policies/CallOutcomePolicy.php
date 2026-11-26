<?php

namespace App\Policies;

use App\Models\CallOutcome;
use App\Models\User;

class CallOutcomePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, CallOutcome $callOutcome): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->hasCapability('can_manage_masters');
    }

    public function update(User $user, CallOutcome $callOutcome): bool
    {
        return $user->hasCapability('can_manage_masters');
    }

    public function toggleActive(User $user, CallOutcome $callOutcome): bool
    {
        return $user->hasCapability('can_manage_masters');
    }

    public function delete(User $user, CallOutcome $callOutcome): bool
    {
        return $user->hasCapability('can_manage_masters');
    }
}
