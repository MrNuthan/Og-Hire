<?php

namespace App\Policies;

use App\Models\Designation;
use App\Models\User;

class DesignationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Designation $designation): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->hasCapability('can_manage_masters');
    }

    public function update(User $user, Designation $designation): bool
    {
        return $user->hasCapability('can_manage_masters');
    }

    public function toggleActive(User $user, Designation $designation): bool
    {
        return $user->hasCapability('can_manage_masters');
    }
}
