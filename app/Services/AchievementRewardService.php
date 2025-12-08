<?php

namespace App\Services;

use App\Models\User;

/**
 * Achievement Reward Service
 * Refactored: Primitives only, no Value Objects.
 */
class AchievementRewardService
{
    private EconomyService $economyService;

    public function __construct(EconomyService $economyService)
    {
        $this->economyService = $economyService;
    }

    public function grantReward(int $userId, int $pointsReward, string $reason): void
    {
        if ($pointsReward <= 0) {
            return; // No reward to grant
        }

        // Get the user model
        $user = User::find($userId);
        if (! $user) {
            return; // User not found
        }

        // Use the EconomyService to properly grant points
        // The description should reflect that this is from an achievement
        // Pass the points reward as base points so that rank multiplier is applied
        $this->economyService->grantPoints($user, $pointsReward, $reason);
    }
}
