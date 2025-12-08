<?php

namespace App\Services;

use App\Models\ActionLog;
use App\Models\RewardItem;
use App\Models\User;
use App\Settings\GeneralSettings;

class ProductEligibilityService
{
    protected $economyService;

    protected $rankService;

    protected $settings;

    // Memoization cache to prevent N+1 queries
    private array $userScanCounts = [];

    public function __construct(
        EconomyService $economyService,
        RankService $rankService,
        GeneralSettings $settings
    ) {
        $this->economyService = $economyService;
        $this->rankService = $rankService;
        $this->settings = $settings;
    }

    public function checkEligibility(User $user, RewardItem $rewardItem): array
    {
        $eligibility = [
            'is_eligible' => true,
            'reasons' => [],
            'eligible_for_free_claim' => false,
        ];

        // Check if user can afford the product
        if (! $this->canAfford($user, $rewardItem)) {
            $eligibility['is_eligible'] = false;
            $eligibility['reasons'][] = 'insufficient_points';
        }

        // Check rank requirements
        if (! $this->meetsRankRequirement($user, $rewardItem)) {
            $eligibility['is_eligible'] = false;
            $eligibility['reasons'][] = 'rank_requirement_not_met';
        }

        // Check if eligible for free claim (welcome gift or referral gift)
        $eligibility['eligible_for_free_claim'] = $this->isEligibleForFreeClaim($user, $rewardItem);

        return $eligibility;
    }

    protected function canAfford(User $user, RewardItem $rewardItem): bool
    {
        $cost = $rewardItem->points_cost;

        // Check if this is eligible for free claim (welcome gift or referral gift)
        if ($this->isEligibleForFreeClaim($user, $rewardItem)) {
            // Allow free claims regardless of cost
            return true;
        }

        // For non-free claims, treat null or 0 as unaffordable/not-for-sale via standard redemption
        // This prevents exploits where users redeem placeholder/draft products with no price
        if ($cost === null || $cost <= 0) {
            return false;
        }

        // Get the authoritative points balance from the user model
        $userPoints = (int) $user->points_balance;

        // Debug logging to see what values are being compared
        \Log::info('ProductEligibilityService.canAfford', [
            'user_id' => $user->id,
            'user_points_balance' => $userPoints,
            'product_points_cost' => $cost,
            'can_afford' => $userPoints >= $cost,
        ]);

        // Check using the authoritative source
        return $userPoints >= $cost;
    }

    protected function meetsRankRequirement(User $user, RewardItem $rewardItem): bool
    {
        if (empty($rewardItem->required_rank_key)) {
            return true;
        }

        // Use the method that works with User model
        $userRank = $this->rankService->determineRankForUser($user);
        $requiredRank = $this->rankService->getRankByKey($rewardItem->required_rank_key);

        if (! $requiredRank) {
            return true; // Invalid rank requirement
        }

        // If we have both ranks, compare their points required
        if ($userRank && $requiredRank) {
            // Compare the points required for the ranks
            // A user 'meets' a rank requirement if their current rank has
            // at least as many points required as the required rank
            $userRankPointsRequired = $userRank->points_required ?? 0;

            return $userRankPointsRequired >= $requiredRank->pointsRequired;
        }

        return false;
    }

    protected function isEligibleForFreeClaim(User $user, RewardItem $rewardItem): bool
    {
        // Use GeneralSettings instead of Config::get
        $welcomeGiftId = $this->settings->welcomeRewardProductId;
        $referralGiftId = $this->settings->referralSignupGiftId;

        if ($rewardItem->id !== $welcomeGiftId && $rewardItem->id !== $referralGiftId) {
            return false;
        }

        // Memoize scan count to prevent N+1 queries
        if (! isset($this->userScanCounts[$user->id])) {
            $this->userScanCounts[$user->id] = ActionLog::where('user_id', $user->id)
                ->where('action_type', 'scan')
                ->count();
        }

        return $this->userScanCounts[$user->id] <= 1;
    }
}
