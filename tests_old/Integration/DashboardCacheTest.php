<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use App\Models\User;
use App\Events\UserPointsGranted;
use App\Listeners\ClearDashboardCacheListener;

class DashboardCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_granting_points_clears_the_dashboard_cache(): void
    {
        // Set up
        $user = User::factory()->create();
        
        // Populate dashboard cache
        $cacheKey = "dashboard:user:{$user->id}";
        Cache::put($cacheKey, ['user_data' => 'test'], 600); // cache for 10 minutes
        
        // Verify cache is set
        $this->assertTrue(Cache::has($cacheKey));
        
        // Create and handle the event that should clear the cache
        $event = new UserPointsGranted($user, 1000, 1500);
        $listener = new ClearDashboardCacheListener();
        $listener->handle($event);
        
        // Assert cache is cleared
        $this->assertFalse(Cache::has($cacheKey));
    }
    
    public function test_dashboard_data_is_cached_on_first_request(): void
    {
        // Set up
        $user = User::factory()->create([
            'points_balance' => 500,
            'lifetime_points' => 1200,
        ]);
        
        $cacheKey = "dashboard:user:{$user->id}";
        
        // Ensure cache is clear initially
        Cache::forget($cacheKey);
        
        // Make the first request to populate cache
        $response1 = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/dashboard');
            
        $response1->assertStatus(200);
        
        // Verify cache is populated
        $this->assertTrue(Cache::has($cacheKey));
    }
}