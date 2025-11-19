<?php

namespace App\Listeners;

use App\Events\FirstProductScanned;
use App\Services\ReferralService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessReferralConversionListener implements ShouldQueue
{
    use InteractsWithQueue;

    private ReferralService $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function handle(FirstProductScanned $event): void
    {
        // Directly access the user from the event
        $user = $event->user;
        
        if ($user) {
            // Process the referral conversion when a referred user makes their first scan
            $this->referralService->processConversion($user);
        }
    }
}