<?php

namespace App\Services;

use App\Models\User;
use App\Settings\GeneralSettings;

final class FirstScanBonusService
{
    public function __construct(
        private GeneralSettings $settings,
        private RedemptionService $redemptionService
    ) {}

    public function awardWelcomeGift(User $user): void
    {
        // 1. Get Config
        $welcomeRewardId = $this->settings->welcomeRewardProductId;
        if (!$welcomeRewardId) {
            return; // No gift configured
        }

        try {
            // 2. Process Redemption (0 cost)
            // We pass 'skipEligibility = true' because the user might have 0 points,
            // but this is a forced system reward.
            $this->redemptionService->processRedemption(
                user: $user,
                rewardItemId: $welcomeRewardId,
                shippingDetails: null, // Uses default address
                variantId: null,
                skipEligibility: true
            );

            \Illuminate\Support\Facades\Log::info("Welcome gift awarded to user {$user->id}");

        } catch (\Exception $e) {
            // If the welcome gift fails (e.g., out of stock), we log it but do NOT fail the transaction.
            // The user still successfully scanned the product.
            // In a strict financial system, you might want to throw here,
            // but for consumer rewards, better to scan successfully and handle the gift error manually.
            \Illuminate\Support\Facades\Log::error("Failed to award welcome gift to user {$user->id}: " . $e->getMessage());
        }
    }
}
