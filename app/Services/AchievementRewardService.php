<?php

namespace App\Services;

use App\Models\TenantUser;

/**
 * Achievement Reward Service
 * Refactored: Primitives only, no Value Objects.
 */
class AchievementRewardService
{
    public function __construct()
    {
    }

    public function grantReward(int $userId, int $pointsReward, string $reason): void
    {
        if ($pointsReward <= 0) {
            return; // No reward to grant
        }

        // Get the user model
        $user = TenantUser::find($userId);
        if (! $user) {
            return; // User not found
        }

        // Use the HasPoints trait to grant points directly
        $user->grantPoints($pointsReward, $reason);
    }
}
