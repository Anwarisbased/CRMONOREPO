<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\ActionLog;
use App\Models\Order;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Services\AnalyticsService;
use App\Repositories\ActionLogRepository;
use App\Services\AchievementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_correctly_calculates_total_scans(): void
    {
        // Set up
        $user = User::factory()->create();
        
        // Create scan logs
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'meta_data' => ['product_id' => 1],
            'created_at' => now()->subDays(3)
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'meta_data' => ['product_id' => 2],
            'created_at' => now()->subDays(2)
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'meta_data' => ['product_id' => 3],
            'created_at' => now()->subDay()
        ]);
        
        // Create a non-scan log that should not be counted
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'points_granted',
            'meta_data' => ['points_change' => 100],
            'created_at' => now()
        ]);

        $analyticsService = app(AnalyticsService::class);
        
        // Run the method
        $result = $analyticsService->getEngagementMetrics($user);
        
        // Assertions
        $this->assertEquals(3, $result['total_scans']);
    }

    public function test_it_correctly_calculates_days_since_last_scan(): void
    {
        // Set up
        $user = User::factory()->create();
        
        // Create a scan from 10 days ago
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'meta_data' => ['product_id' => 1],
            'created_at' => now()->subDays(10)
        ]);

        $analyticsService = app(AnalyticsService::class);
        
        // Run the method
        $result = $analyticsService->getEngagementMetrics($user);
        
        // Assertions
        $this->assertEquals(10, $result['days_since_last_scan']);
    }
}