<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    private HistoryService $historyService;
    private AnalyticsService $analyticsService;
    private RankService $rankService;

    public function __construct(
        HistoryService $historyService,
        AnalyticsService $analyticsService,
        RankService $rankService
    ) {
        $this->historyService = $historyService;
        $this->analyticsService = $analyticsService;
        $this->rankService = $rankService;
    }

    /**
     * Get dashboard data for a user with caching
     */
    public function getDashboardData(User $user): array
    {
        $cacheKey = "dashboard:user:{$user->id}";
        
        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($user) {
            $user->loadMissing(['rank']); // Ensure user has rank loaded
            
            $rankProgress = $this->rankService->getRankProgressData($user);
            $engagement = $this->analyticsService->getEngagementMetrics($user);
            $recentActivity = $this->historyService->getRecentActivity($user)->toArray();
            
            // Assemble all data into a single array
            return [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'points_balance' => $user->points_balance,
                    'lifetime_points' => $user->lifetime_points,
                ],
                'rank_progress' => $rankProgress,
                'engagement_metrics' => $engagement,
                'recent_activity' => $recentActivity,
            ];
        });
    }
}