<?php

namespace App\Listeners;

use App\Events\UserCreated;
use App\Services\ReferralService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleNewUserReferralListener implements ShouldQueue
{
    use InteractsWithQueue;

    private ReferralService $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function handle(UserCreated $event): void
    {
        // Generate referral code for the new user
        $this->referralService->generateReferralCodeForUser($event->user);

        // If a referral code was used during registration, establish the referral link
        if ($event->referralCodeUsed) {
            $this->referralService->establishReferralLink($event->user, $event->referralCodeUsed);
        }
    }
}
