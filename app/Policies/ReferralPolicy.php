<?php

namespace App\Policies;

use App\Models\Referral;
use App\Models\User;

class ReferralPolicy
{
    public function nudge(User $user, Referral $referral): bool
    {
        return $referral->referrer_user_id === $user->id && $referral->status === 'pending';
    }
}
