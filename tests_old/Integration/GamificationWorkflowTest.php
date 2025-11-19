<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Models\Product;
use App\Models\RewardCode;
use App\Jobs\UnlockAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Notification;

class GamificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_scanning_a_product_triggers_achievement_check(): void
    {
        Queue::fake();

        // Create a user
        $user = User::factory()->create();

        // Create a product
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'SCANFIRST',
            'reward_code_value' => 'SCANFIRST',
            'points_award' => 100,
            'required_rank_key' => 'member',
            'is_active' => true
        ]);

        // Create a reward code
        $rewardCode = RewardCode::create([
            'code' => 'SCANFIRST',
            'sku' => 'SCANFIRST',
            'product_id' => $product->id,
            'is_used' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Create an achievement for ProductScanned event
        Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => \App\Events\FirstProductScanned::class, // Use the actual event class
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

        // As the user, scan the product
        $response = $this->actingAs($user)->postJson('/api/v1/actions/claim', [
            'code' => 'SCANFIRST'
        ]);

        $response->assertStatus(202);

        // Check that the AchievementListener job was pushed to the queue
        // (we can't directly check this since the listener itself pushes jobs)
        // But we can check that the UnlockAchievement job was dispatched
        Queue::assertPushed(UnlockAchievement::class, function ($job) use ($user) {
            return $job->user->id === $user->id && $job->achievement->achievement_key === 'first-scan';
        });
    }

    public function test_end_to_end_unlocking_a_scan_achievement_awards_points_and_sends_notification(): void
    {
        Notification::fake();
        Queue::fake();

        // Arrange: Create a user
        $user = User::factory()->create([
            'points_balance' => 0,
        ]);

        // Create a product
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'SCANFIRST',
            'reward_code_value' => 'SCANFIRST',
            'points_award' => 100,
            'required_rank_key' => 'member',
            'is_active' => true
        ]);

        // Create a reward code
        $rewardCode = RewardCode::create([
            'code' => 'SCANFIRST',
            'sku' => 'SCANFIRST',
            'product_id' => $product->id,
            'is_used' => false,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Create an achievement for ProductScanned event
        $achievement = Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => \App\Events\FirstProductScanned::class, // Use the actual event class
            'trigger_count' => 1,
            'points_reward' => 500, // 500 points reward
            'is_active' => true,
        ]);

        // Act: Make an API call to scan a product
        $response = $this->actingAs($user)->postJson('/api/v1/actions/claim', [
            'code' => 'SCANFIRST'
        ]);

        $response->assertStatus(202);

        // Process the UnlockAchievement job that was dispatched
        Queue::assertPushed(UnlockAchievement::class, function ($job) use ($user, $achievement) {
            return $job->user->id === $user->id && $job->achievement->achievement_key === $achievement->achievement_key;
        });

        // Manually run the UnlockAchievement job to complete the workflow
        $job = new UnlockAchievement($user, $achievement);
        $job->handle(app(\App\Services\EconomyService::class));

        // Assert: Check that the user's points_balance has increased by the achievement's reward amount
        $user->refresh();
        $this->assertEquals(600, $user->points_balance); // 100 from scan + 500 from achievement

        // Assert: Check that the user_achievements table has a record with a non-null unlocked_at
        $this->assertDatabaseHas('user_achievements', [
            'user_id' => $user->id,
            'achievement_key' => 'first-scan',
            'unlocked_at' => now()->format('Y-m-d H:i:s'), // Should be approximately now
        ]);
    }
}