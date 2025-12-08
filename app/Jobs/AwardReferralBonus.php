<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\EconomyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AwardReferralBonus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public User $referrer;

    public User $invitee;

    public int $points;

    public function __construct(User $referrer, User $invitee, int $points)
    {
        $this->referrer = $referrer;
        $this->invitee = $invitee;
        $this->points = $points;
    }

    public function handle(EconomyService $economyService): void
    {
        // Grant the bonus points to the referrer
        $economyService->grantPoints(
            $this->referrer,
            $this->points,
            "Referral bonus for {$this->invitee->email}"
        );

        // Optionally send a notification to the referrer
        // $this->referrer->notify(new ReferralBonusAwardedNotification($this->points, $this->invitee));
    }
}
