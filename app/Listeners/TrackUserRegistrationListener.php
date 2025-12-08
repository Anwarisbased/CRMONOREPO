<?php

namespace App\Listeners;

use App\Events\UserCreated;
use App\Services\CDPService;
use Illuminate\Contracts\Queue\ShouldQueue;

// Queued Listener: API calls should be backgrounded
class TrackUserRegistrationListener implements ShouldQueue
{
    public function __construct(private CDPService $cdpService) {}
    
    public function handle(UserCreated $event): void
    {
        $this->cdpService->track(
            $event->user->id, 
            'user_created', 
            ['signup_method' => 'password', 'referral_code_used' => $event->referralCodeUsed]
        );
    }
}