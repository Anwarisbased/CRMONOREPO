<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\ActionLog;
use App\Models\Order;
use App\Services\HistoryService;
use App\Services\AnalyticsService;
use App\Repositories\ActionLogRepository;
use App\Services\AchievementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;

class HistoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_formats_points_history_correctly(): void
    {
        // Set up
        $user = User::factory()->create();
        $actionLogRepo = $this->createMock(ActionLogRepository::class);
        $historyService = new HistoryService($actionLogRepo);
        
        // We can't easily test the full implementation without changing how the service works
        // Instead, let's test with a real implementation
        $historyService = app(HistoryService::class);
        
        // Create test data
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'points_granted',
            'meta_data' => ['points_change' => 100, 'description' => 'Daily Bonus'],
            'created_at' => now()->subDays(2)
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'redeem',
            'meta_data' => ['points_change' => -300, 'description' => 'Redemption'],
            'created_at' => now()->subDay()
        ]);

        // Run the method
        $result = $historyService->getRecentActivity($user, 10);
        
        // Assertions
        $this->assertIsObject($result);
        $this->assertGreaterThanOrEqual(2, $result->count());
        
        $first = $result->first();
        $this->assertIsArray($first);
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('date', $first);
        $this->assertArrayHasKey('action_type', $first);
        $this->assertArrayHasKey('description', $first);
        $this->assertArrayHasKey('points_change', $first);
    }

    public function test_it_paginates_history_results(): void
    {
        // Set up
        $user = User::factory()->create();
        
        // Create multiple logs to test pagination
        for ($i = 0; $i < 25; $i++) {
            ActionLog::create([
                'user_id' => $user->id,
                'action_type' => 'points_granted',
                'meta_data' => ['points_change' => 50, 'description' => "Bonus #{$i}"],
                'created_at' => now()->subDays($i)
            ]);
        }

        $historyService = app(HistoryService::class);
        
        // Run the method
        $result = $historyService->getPointsHistory($user, 10);
        
        // Assertions
        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(25, $result->total());
        $this->assertCount(10, $result->items());
    }
}