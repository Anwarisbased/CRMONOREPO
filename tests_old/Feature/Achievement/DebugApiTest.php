<?php

namespace Tests\Feature\Achievement;

use Tests\TestCase;
use App\Models\User;
use App\Models\Achievement;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DebugApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_achievement_response_structure(): void
    {
        // Create a user for authentication
        $user = User::factory()->create();

        // Create an achievement
        Achievement::create([
            'achievement_key' => 'debug-test',
            'title' => 'Debug Test',
            'description' => 'A test achievement for debugging',
            'trigger_event' => 'ProductScanned',
            'trigger_count' => 1,
            'points_reward' => 100,
            'is_active' => true,
        ]);

    $response = $this->actingAs($user)->getJson('/api/v1/achievements');
        
        // Dump the response to see the actual structure
        $response->dump();
        
        $response->assertStatus(200);
    }
}