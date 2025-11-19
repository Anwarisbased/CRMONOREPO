<?php

namespace Tests\Feature\Achievement;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use App\Models\UserAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fetches_all_active_achievements(): void
    {
        // Create a user for authentication
        $user = User::factory()->create();

        // Create some achievements
        Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

        Achievement::create([
            'achievement_key' => 'five-scans',
            'title' => 'Five Scans',
            'description' => 'Complete five product scans',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5,
            'points_reward' => 250,
            'is_active' => true,
        ]);

        // Create an inactive achievement
        Achievement::create([
            'achievement_key' => 'inactive-achievement',
            'title' => 'Inactive Achievement',
            'description' => 'This achievement is inactive',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 1,
            'points_reward' => 50,
            'is_active' => false,
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/achievements');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'achievements' => [
                    '*' => [
                        'achievement_key',
                        'title',
                        'description',
                        'points_reward',
                        'trigger_event',
                        'trigger_count',
                    ]
                ]
            ]);
    }

    public function test_it_fetches_an_authenticated_users_unlocked_achievements(): void
    {
        // Create a user
        $user = User::factory()->create();

        // Create achievements
        $achievement1 = Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

        $achievement2 = Achievement::create([
            'achievement_key' => 'five-scans',
            'title' => 'Five Scans',
            'description' => 'Complete five product scans',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5,
            'points_reward' => 250,
            'is_active' => true,
        ]);

        // Create an in-progress achievement (not unlocked yet)
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => 'first-scan',
            'trigger_count' => 1,
            'unlocked_at' => now(), // Unlocked
        ]);

        // Create a locked achievement
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => 'five-scans',
            'trigger_count' => 3, // In progress (3/5)
            'unlocked_at' => null, // Not unlocked
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/achievements/unlocked');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'achievements' => [
                    '*' => [
                        'achievement_key',
                        'title',
                        'description',
                        'points_reward',
                    ]
                ]
            ]);
    }

    public function test_it_fetches_an_authenticated_users_locked_and_in_progress_achievements(): void
    {
        // Create a user
        $user = User::factory()->create();

        // Create achievements
        $achievement1 = Achievement::create([
            'achievement_key' => 'first-scan',
            'title' => 'First Scan',
            'description' => 'Complete your first product scan',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

        $achievement2 = Achievement::create([
            'achievement_key' => 'five-scans',
            'title' => 'Five Scans',
            'description' => 'Complete five product scans',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 5,
            'points_reward' => 250,
            'is_active' => true,
        ]);

        // Create an unlocked achievement
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => 'first-scan',
            'trigger_count' => 1,
            'unlocked_at' => now(), // Unlocked
        ]);

        // Create a locked achievement with progress
        UserAchievement::create([
            'user_id' => $user->id,
            'achievement_key' => 'five-scans',
            'trigger_count' => 3, // In progress (3/5)
            'unlocked_at' => null, // Not unlocked
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/achievements/locked');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'achievements' => [
                    '*' => [
                        'achievement_key',
                        'title',
                        'description',
                        'points_reward',
                        'trigger_event',
                        'trigger_count',
                    ]
                ]
            ]);
    }
}