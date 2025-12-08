<?php

namespace App\Services;

use App\Events\ReferralConverted;
use App\Events\ReferralInviteeSignedUp;
use App\Jobs\AwardReferralBonus;
use App\Models\Referral;
use App\Models\TenantUser;
use App\Settings\GeneralSettings;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
Referral Service
Refactored: Centralized Logic.
Handles Code Generation
Handles Linking (Registration)
Handles Conversion (First Scan)
Handles Nudging (Communication)
*/
class ReferralService
{
    public function __construct(
        private GeneralSettings $settings
    ) {}

    /**
     * Centralized entry point for when a new user is created.
     * Handles both code generation and linking in one cohesive flow.
     */
    public function handleNewUser(TenantUser $user, ?string $referralCodeUsed): void
    {
        // 1. Every user gets their own code immediately
        $this->generateReferralCodeForUser($user);
        // 2. If they signed up with a code, establish the link
        if ($referralCodeUsed) {
            $this->establishReferralLink($user, $referralCodeUsed);
        }
    }

    public function generateReferralCodeForUser(TenantUser $user): string
    {
        if ($user->referral_code) {
            return $user->referral_code;
        }
        $baseCode = $user->first_name ? strtoupper(substr($user->first_name, 0, 3)) : 'USR';
        $suffix = Str::upper(Str::random(4));
        $code = $baseCode.$suffix;

        // Simple retry logic for uniqueness
        $attempts = 0;
        while (TenantUser::where('referral_code', $code)->exists() && $attempts < 10) {
            $suffix = Str::upper(Str::random(4));
            $code = $baseCode.$suffix;
            $attempts++;
        }

        // Fallback for extreme collision cases
        if (TenantUser::where('referral_code', $code)->exists()) {
            $code = $baseCode.Str::upper(Str::random(2)).time();
        }

        $user->update(['referral_code' => $code]);
        return $code;
    }

    public function establishReferralLink(TenantUser $invitee, string $referralCodeUsed): void
    {
        if ($invitee->referral_code === $referralCodeUsed) return;
        $referrer = TenantUser::where('referral_code', $referralCodeUsed)->first();

        // Validate referrer exists and isn't the invitee
        if (! $referrer || $referrer->id === $invitee->id) {
            return;
        }

        // Create the record
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referralCodeUsed,
            'status' => 'pending',
        ]);

        // Optimization: denormalize for easier lookup
        $invitee->update(['referred_by_user_id' => $referrer->id]);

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
        if (! $referral) {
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

    public function get_user_referral_data(int $userId): array
    {
        $user = TenantUser::find($userId);
        if (! $user) return [];
        $referrals = \App\Models\Referral::where('referrer_user_id', $user->id)->get();

        $totalReferrals = $referrals->count();
        $convertedReferrals = $referrals->where('status', 'converted')->count();
        $conversionRate = $totalReferrals > 0 ? ($convertedReferrals / $totalReferrals) : 0;

        return [
            'referrals' => $referrals->map(fn ($r) => [
                'id' => $r->id,
                'invitee_email' => $r->invitee->email ?? 'Unknown',
                'status' => $r->status,
                'converted_at' => $r->converted_at?->toIso8601String(),
                'bonus_points_awarded' => $r->bonus_points_awarded,
                'created_at' => $r->created_at->toIso8601String(),
            ])->toArray(),
            'stats' => [
                'total_referrals' => $totalReferrals,
                'converted_referrals' => $convertedReferrals,
                'conversion_rate' => $conversionRate,
            ],
        ];
    }

    /**
     * Generate the Nudge Message (Moved from ReferralNudgeService)
     */
    public function generateNudgeMessage(Referral $referral): array
    {
        if ($referral->status !== 'pending') {
            throw new InvalidArgumentException('Can only nudge referrals that are still pending.');
        }
        $referrer = $referral->referrer;
        $referrerName = ($referrer && !empty($referrer->first_name)) ? $referrer->first_name : 'A friend';
        $referralCode = $referrer->referral_code ?? $referral->referral_code;
        $frontendUrl = rtrim($this->settings->frontendUrl, '/');
        $shareUrl = "{$frontendUrl}/register";
        if (!empty($referralCode)) {
            $shareUrl = "{$frontendUrl}/register?ref={$referralCode}";
        } else {
            $shareUrl = "{$frontendUrl}/register";
        }

        // Personalize the share text; if no code exists, omit the code mention.
        if (! empty($referralCode)) {
            $shareText = "Hey! Just a friendly reminder to sign up for CannaRewards using my code. You get a welcome gift, and it helps me out too! Here's the link: {$shareUrl}";
        } else {
            $shareText = "Hey! Just a friendly reminder to sign up for CannaRewards using the link below — you'll get a welcome gift and it helps me out too: {$shareUrl}";
        }

        return [
            'title' => "Reminder from {$referrerName}!",
            'text' => $shareText,
            'url' => $shareUrl,
        ];
    }
}
