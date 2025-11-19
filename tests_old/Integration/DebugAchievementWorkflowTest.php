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
use Illuminate\Support\Facades\Event;

class DebugAchievementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_achievement_workflow(): void
    {
        Queue::fake();
        Event::fake();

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

        // Create an achievement for FirstProductScanned event
        $achievement = Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => \App\Events\FirstProductScanned::class,
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

        // Debug: Check what's in the database
        \Log::info('Achievements in database:', Achievement::all()->toArray());
        \Log::info('Users in database:', User::all()->toArray());

        // As the user, scan the product
        $response = $this->actingAs($user)->postJson('/api/v1/actions/claim', [
            'code' => 'SCANFIRST'
        ]);

        $response->assertStatus(202);

        // Check if the FirstProductScanned event was dispatched
        Event::assertDispatched(\App\Events\FirstProductScanned::class);

        // Check if the AchievementListener was called
        // (we can't directly check this, but we can check if the UnlockAchievement job was dispatched)
        // Queue::assertPushed(UnlockAchievement::class, function ($job) use ($user, $achievement) {
        //     return $job->user->id === $user->id && $job->achievement->achievement_key === $achievement->achievement_key;
        // });
    }
}