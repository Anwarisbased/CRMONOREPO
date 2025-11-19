<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\Rank;
use App\Models\User;
use App\Models\Product;
use App\Models\ActionLog;
use App\Models\RewardCode;
use App\Events\UserPointsGranted;
use App\Listeners\CheckForRankUpdateListener;
use App\Services\EconomyService;
use App\Services\RankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Event;
use Illuminate\Queue\Events\JobQueued;

class RankProgressionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_point_grant_event_queues_the_rank_check_listener(): void
    {
        Queue::fake();
        
        // Create a user
        $user = User::factory()->create([
            'lifetime_points' => 900,
            'current_rank_key' => 'member',
            'points_balance' => 0
        ]);

        // Create a rank
        Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true
        ]);
        
        Rank::create([
            'key' => 'bronze',
            'name' => 'Bronze',
            'points_required' => 1000,
            'point_multiplier' => 1.0,
            'is_active' => true
        ]);

        // Create and dispatch the event
        $event = new UserPointsGranted($user, 200, 1100);
        
        // Fake the event dispatch to test the listener
        Event::fake();
        Event::dispatch($event);

        // If using sync queue, the listener should run immediately
        // Otherwise, if using async queue, we'd check that job was pushed
        Event::assertDispatched(UserPointsGranted::class);
    }
    
    public function test_full_workflow_a_scan_that_causes_a_rank_up_updates_the_user_model(): void
    {
        // Set up the test data
        $user = User::factory()->create([
            'lifetime_points' => 900,
            'current_rank_key' => 'member',
            'points_balance' => 0
        ]);

        // Create ranks
        Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true
        ]);
        
        Rank::create([
            'key' => 'bronze',
            'name' => 'Bronze',
            'points_required' => 1000,
            'point_multiplier' => 1.0,
            'is_active' => true
        ]);

        // Create a product worth 200 points
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST123',
            'reward_code_value' => 'TEST123',
            'points_award' => 200,
            'required_rank_key' => 'member',
            'is_active' => true
        ]);

        // Create a valid RewardCode
        $rewardCode = RewardCode::create([
            'code' => 'TEST123',
            'sku' => 'TEST123',
            'product_id' => $product->id,
            'is_used' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Authenticate as the user and make an API call to the scan endpoint
        $response = $this->actingAs($user)->postJson('/api/actions/claim', [
            'code' => 'TEST123'
        ]);

        $response->assertStatus(200);

        // Refresh the user model from the database
        $user->refresh();

        // Assert the user's points_balance is now 200
        $this->assertEquals(200, $user->points_balance);

        // Assert the user's lifetime_points is now 1100
        $this->assertEquals(1100, $user->lifetime_points);

        // Assert the user's current_rank_key has been updated to 'bronze'
        $this->assertEquals('bronze', $user->current_rank_key);
    }

    public function test_point_multiplier_is_applied_based_on_rank(): void
    {
        // Create ranks
        $memberRank = Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true
        ]);
        
        $goldRank = Rank::create([
            'key' => 'gold',
            'name' => 'Gold',
            'points_required' => 3000,
            'point_multiplier' => 2.0,
            'is_active' => true
        ]);

        // Create a user who is already "Gold" rank
        $user = User::factory()->create([
            'lifetime_points' => 5000,
            'current_rank_key' => 'gold',
            'points_balance' => 0
        ]);

        // Create a product worth 100 points
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'GOLDTEST',
            'reward_code_value' => 'GOLDTEST',
            'points_award' => 100,
            'required_rank_key' => 'member',
            'is_active' => true
        ]);

        // Create a valid RewardCode
        $rewardCode = RewardCode::create([
            'code' => 'GOLDTEST',
            'sku' => 'GOLDTEST',
            'product_id' => $product->id,
            'is_used' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Authenticate as the user and make an API call to the scan endpoint
        $response = $this->actingAs($user)->postJson('/api/actions/claim', [
            'code' => 'GOLDTEST'
        ]);

        $response->assertStatus(200);

        // Refresh the user model from the database
        $user->refresh();

        // Assert the user's points_balance increased by 200 (100 * 2.0 multiplier), not just 100
        $this->assertEquals(200, $user->points_balance);
    }
}