<?php

namespace App\Services;

use App\Models\Referral;
use App\Settings\GeneralSettings;
use InvalidArgumentException;

class ReferralNudgeService
{
    // Keep settings optional so the service can be instantiated manually in tests
    // without the container. If not provided, we fall back to the application
    // container to resolve GeneralSettings.
    public function __construct(private ?GeneralSettings $settings = null) {}

    public function generateNudgeMessage(Referral $referral): array
    {
        if ($referral->status !== 'pending') {
            throw new InvalidArgumentException('Can only nudge referrals that are still pending.');
        }

        $referrer = $referral->referrer;

        // Safely determine the referrer display name — fall back to a
        // generic label when referrer is not available.
        $referrerName = 'A friend';
        if ($referrer && !empty($referrer->first_name)) {
            $referrerName = $referrer->first_name;
        }

        // Try to use the referrer's referral code; fall back to the
        // referral record's own code if available.
        $referralCode = null;
        if ($referrer && !empty($referrer->referral_code)) {
            $referralCode = $referrer->referral_code;
        } elseif (!empty($referral->referral_code)) {
            $referralCode = $referral->referral_code;
        }

        // Resolve settings from container when not injected.
        $settings = $this->settings ?? app(GeneralSettings::class);
        $frontendUrl = rtrim($settings->frontendUrl, '/');

        // Build the share URL; if there's no referral code, do not append
        // the query parameter so the URL remains valid.
        $shareUrl = $frontendUrl . '/register';
        if (!empty($referralCode)) {
            $shareUrl .= "?ref={$referralCode}";
        }

        // Personalize the share text; if no code exists, omit the code mention.
        if (!empty($referralCode)) {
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