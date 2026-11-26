<?php

namespace App\Policies;

use App\Models\Offer;
use App\Models\User;

class OfferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasCapability('can_propose_offer')
            || $user->hasCapability('can_approve_offer')
            || $user->hasCapability('can_view_all_candidates');
    }

    public function propose(User $user): bool
    {
        return $user->hasCapability('can_propose_offer');
    }

    public function decide(User $user, Offer $offer): bool
    {
        return $user->hasCapability('can_approve_offer');
    }
}
