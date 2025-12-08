<?php

namespace App\Jobs;

use App\Models\TenantUser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AwardReferralBonus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public TenantUser $referrer;

    public TenantUser $invitee;

    public int $points;

    public function __construct(TenantUser $referrer, TenantUser $invitee, int $points)
    {
        $this->referrer = $referrer;
        $this->invitee = $invitee;
        $this->points = $points;
    }

    public function handle(): void
    {
        // Grant the bonus points to the referrer using HasPoints trait
        $this->referrer->grantPoints(
            $this->points,
            "Referral bonus for {$this->invitee->email}"
        );

        // Optionally send a notification to the referrer
        // $this->referrer->notify(new ReferralBonusAwardedNotification($this->points, $this->invitee));
    }
}
