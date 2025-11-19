<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\ActionLog;
use Illuminate\Support\Facades\DB;

class HistoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_a_paginated_list_of_point_transactions(): void
    {
        // Set up
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // Create some log entries for the authenticated user
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'points_granted',
            'meta_data' => json_encode(['points_change' => 100, 'description' => 'Daily Login Bonus']),
            'created_at' => now()->subDays(2)
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'redeem',
            'meta_data' => json_encode(['points_change' => -500, 'description' => 'Redeemed: Cool T-Shirt']),
            'created_at' => now()->subDay()
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'achievement_unlocked',
            'meta_data' => json_encode(['points_change' => 200, 'description' => 'Achievement Unlocked: First Scan']),
            'created_at' => now()
        ]);

        // Create a log for another user (should not appear in response)
        ActionLog::create([
            'user_id' => $otherUser->id,
            'action_type' => 'points_granted',
            'meta_data' => json_encode(['points_change' => 50, 'description' => 'Other User Bonus']),
            'created_at' => now()
        ]);

        // Act
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/history');

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'date',
                        'action_type',
                        'description',
                        'points_change'
                    ]
                ],
                'links' => [
                    'first',
                    'last', 
                    'prev',
                    'next'
                ],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page', 
                    'path',
                    'per_page',
                    'to',
                    'total'
                ]
            ]);
            
        // Should return the 3 items for the authenticated user
        $response->assertJsonCount(3, 'data');
    }

    public function test_it_filters_correct_action_types(): void
    {
        // Set up
        $user = User::factory()->create();

        // Create logs with various action types
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'points_granted',
            'meta_data' => json_encode(['points_change' => 100, 'description' => 'Points Granted']),
            'created_at' => now()
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'redeem',
            'meta_data' => json_encode(['points_change' => -200, 'description' => 'Redemption']),
            'created_at' => now()
        ]);
        
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',  // This should not be included
            'meta_data' => json_encode(['description' => 'Product Scan']),
            'created_at' => now()
        ]);

        // Act
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/history');

        // Should only return points_granted and redeem actions, not scan
        $response->assertJsonCount(2, 'data');
    }
}