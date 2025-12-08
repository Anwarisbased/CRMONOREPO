<?php

namespace App\Listeners;

use App\Events\UserCreated;
use App\Services\ReferralService;

/**
Assign Referral Code Listener
Refactored: Now extremely thin. Just delegates to the Service.
This keeps the dependency out of UserService while keeping logic centralized in ReferralService.
*/
class AssignReferralCodeListener
{
    public function __construct(private ReferralService $referralService) {}

    public function handle(UserCreated $event): void
    {
        // One call to handle all "New User" referral logic
        $this->referralService->handleNewUser($event->user, $event->referralCodeUsed);
    }
}