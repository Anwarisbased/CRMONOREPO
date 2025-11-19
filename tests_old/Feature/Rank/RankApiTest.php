<?php

namespace Tests\Feature\Rank;

use Tests\TestCase;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class RankApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_all_ranks_endpoint_returns_active_ordered_ranks(): void
    {
        // Create some ranks
        Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true,
            'sort_order' => 1
        ]);
        
        Rank::create([
            'key' => 'silver',
            'name' => 'Silver',
            'points_required' => 1000,
            'point_multiplier' => 1.2,
            'is_active' => true,
            'sort_order' => 2
        ]);
        
        Rank::create([
            'key' => 'gold',
            'name' => 'Gold',
            'points_required' => 5000,
            'point_multiplier' => 1.5,
            'is_active' => true,
            'sort_order' => 3
        ]);

    $response = $this->getJson('/api/v1/ranks');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'ranks' => [
                    '*' => [
                        'key',
                        'name',
                        'points_required',
                        'point_multiplier'
                    ]
                ]
            ])
            ->assertJson([
                'ranks' => [
                    [
                        'key' => 'member',
                        'name' => 'Member',
                        'points_required' => 0,
                        'point_multiplier' => 1.0
                    ],
                    [
                        'key' => 'silver',
                        'name' => 'Silver',
                        'points_required' => 1000,
                        'point_multiplier' => 1.2
                    ],
                    [
                        'key' => 'gold',
                        'name' => 'Gold',
                        'points_required' => 5000,
                        'point_multiplier' => 1.5
                    ]
                ]
            ]);
    }

    public function test_get_my_rank_endpoint_returns_correct_progress_data_for_authenticated_user(): void
    {
        // Create ranks
        Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true,
            'sort_order' => 1
        ]);
        
        Rank::create([
            'key' => 'silver',
            'name' => 'Silver',
            'points_required' => 1000,
            'point_multiplier' => 1.2,
            'is_active' => true,
            'sort_order' => 2
        ]);

        // Create a user with 750 lifetime points
        $user = User::factory()->create([
            'lifetime_points' => 750,
            'current_rank_key' => 'member'
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/rank');

        $response->assertStatus(200)
            ->assertJson([
                'current_rank' => [
                    'key' => 'member',
                    'name' => 'Member',
                    'points_required' => 0,
                    'point_multiplier' => 1.0
                ],
                'next_rank' => [
                    'key' => 'silver',
                    'name' => 'Silver',
                    'points_required' => 1000,
                    'point_multiplier' => 1.2
                ],
                'progress_percent' => 75
            ]);
    }
}