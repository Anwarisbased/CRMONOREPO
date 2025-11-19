<?php

namespace App\Services;

use App\Models\User;
use App\Models\ActionLog;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    private AchievementService $achievementService;

    public function __construct(
        AchievementService $achievementService
    ) {
        $this->achievementService = $achievementService;
    }

    /**
     * Calculate engagement metrics for a user
     */
    public function getEngagementMetrics(User $user): array
    {
        // Calculate total scans
        $totalScans = ActionLog::where('user_id', $user->id)
            ->where('action_type', 'scan')
            ->count();

        // Calculate total redemptions by counting orders
        $totalRedemptions = \App\Models\Order::where('user_id', $user->id)
            ->where('is_canna_redemption', true)
            ->count();

        // Get total achievements unlocked
        $totalAchievementsUnlocked = $user->achievements()->count();

        // Calculate days since last scan
        $lastScanLog = ActionLog::where('user_id', $user->id)
            ->where('action_type', 'scan')
            ->orderBy('created_at', 'desc')
            ->first();

        $daysSinceLastScan = $lastScanLog ? 
            now()->diffInDays($lastScanLog->created_at) : 
            null;

        return [
            'total_scans' => $totalScans,
            'total_redemptions' => $totalRedemptions,
            'total_achievements_unlocked' => $totalAchievementsUnlocked,
            'days_since_last_scan' => $daysSinceLastScan,
        ];
    }
}