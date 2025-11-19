<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\ActionLog;
use App\Models\Rank;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_a_complete_dashboard_structure_for_authenticated_user(): void
    {
        // Set up
        $user = User::factory()->create([
            'points_balance' => 500,
            'lifetime_points' => 1200,
            'current_rank_key' => 'bronze',
        ]);
        
        // Create a rank for the user
        Rank::factory()->create([
            'key' => 'bronze',
            'name' => 'Bronze',
            'points_required' => 0,
            'point_multiplier' => 1.0
        ]);
        
        // Create some action logs for the user
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'points_granted',
            'meta_data' => ['points_change' => 100, 'description' => 'Daily Login Bonus'],
            'created_at' => now()->subDay()
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'redeem',
            'meta_data' => ['points_change' => -300, 'description' => 'Redeemed: Gift Card'],
            'created_at' => now()
        ]);

        // Act
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'points_balance',
                    'lifetime_points'
                ],
                'rank_progress' => [
                    'current_rank' => [
                        'name',
                        'key',
                        'points_required'
                    ],
                    'next_rank' => [
                        'name',
                        'key',
                        'points_required'
                    ],
                    'progress_percentage',
                    'points_needed_for_next_rank'
                ],
                'engagement_metrics' => [
                    'total_scans',
                    'total_redemptions',
                    'total_achievements_unlocked',
                    'days_since_last_scan'
                ],
                'recent_activity' => [
                    '*' => [
                        'id',
                        'date',
                        'action_type',
                        'description',
                        'points_change'
                    ]
                ]
            ]);
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        // Act
    $response = $this->getJson('/api/v1/dashboard');

        // Assert
        $response->assertStatus(401);
    }
}