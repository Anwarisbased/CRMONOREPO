<?php

namespace App\Services;

use App\Models\Referral;
use App\Models\User;
use App\Events\ReferralInviteeSignedUp;
use App\Events\ReferralConverted;
use App\Jobs\AwardReferralBonus;
use Illuminate\Support\Str;

class ReferralService
{
    private EconomyService $economyService;

    public function __construct(
        EconomyService $economyService
    ) {
        $this->economyService = $economyService;
    }

    /**
     * Generate a unique referral code for a user
     */
    public function generateReferralCodeForUser(User $user): string
    {
        if ($user->referral_code) {
            return $user->referral_code;
        }

        // Generate unique referral code
        $baseCode = $user->first_name ? strtoupper(substr($user->first_name, 0, 3)) : 'USR';
        $suffix = Str::upper(Str::random(4));
        $code = $baseCode . $suffix;

        // Make sure it's unique
        $attempts = 0;
        while (User::where('referral_code', $code)->exists() && $attempts < 10) {
            $suffix = Str::upper(Str::random(4));
            $code = $baseCode . $suffix;
            $attempts++;
        }

        // If we're still having issues after 10 attempts, just add a timestamp
        if (User::where('referral_code', $code)->exists()) {
            $code = $baseCode . Str::upper(Str::random(2)) . time();
        }

        // Save to user
        $user->update(['referral_code' => $code]);

        return $code;
    }

    /**
     * Establish referral link when a user signs up with a referral code
     */
    public function establishReferralLink(User $invitee, string $referralCodeUsed): void
    {
        // Find referrer by referral code
        $referrer = User::where('referral_code', $referralCodeUsed)->first();

        // Make sure referrer exists and is not the same as the invitee
        if (!$referrer || $referrer->id === $invitee->id) {
            return;
        }

        // Create referral record
        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referralCodeUsed, // Store the code used for reference, though we don't need it for logic
            'status' => 'pending',
        ]);

        // Update the invitee's referred_by_user_id for quick lookups
        $invitee->update(['referred_by_user_id' => $referrer->id]);

        // Dispatch event
        ReferralInviteeSignedUp::dispatch($referrer, $invitee);
    }

    /**
     * Process referral conversion when invitee performs their first scan
     */
    public function processConversion(User $invitee): void
    {
        // Find the pending referral for this invitee
        $referral = Referral::where('invitee_user_id', $invitee->id)
            ->where('status', 'pending')
            ->first();

        // If no pending referral exists, do nothing
        if (!$referral) {
            return;
        }

        // Update the referral status and converted_at
        $referral->update([
            'status' => 'converted',
            'converted_at' => now(),
        ]);

        // Get the bonus amount from config
        $bonusPoints = config('cannarewards.referral_bonus_points', 500);

        // Dispatch a job to handle the reward
        AwardReferralBonus::dispatch($referral->referrer, $invitee, $bonusPoints);

        // Update the bonus_points_awarded on the referral record
        $referral->update([
            'bonus_points_awarded' => $bonusPoints,
        ]);

        // Dispatch event
        ReferralConverted::dispatch($referral->referrer, $invitee);
    }
}