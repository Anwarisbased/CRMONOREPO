<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\RewardCode;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DebugClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_claim_endpoint(): void
    {
        // Create a user
        $user = User::factory()->create();

        // Create a product
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST123',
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

        // Make an API call to scan a product
        $response = $this->actingAs($user)->postJson('/api/actions/claim', [
            'code' => 'SCANFIRST'
        ]);

        // Dump the response to see the error
        $response->dump();
        
        $response->assertStatus(200);
    }
}