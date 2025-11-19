<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Repositories\UserRepository;
use App\Domain\ValueObjects\UserId;

class RedeemEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_redeem_endpoint_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/actions/redeem', [
            'product_id' => 1,
            'shipping_details' => ['first_name' => 'Test']
        ]);

        $response->assertStatus(401);
    }

    public function test_user_can_redeem_product_with_sufficient_points(): void
    {
        // ARRANGE
        // Create a specific product for this test with known cost
        $product = Product::create([
            'name' => 'Test Redemption Product',
            'sku' => 'TEST-REDEEM-001',
            'points_cost' => 5000,
            'is_active' => true,
            'status' => 'publish'
        ]);

        $user = User::factory()->create([
            'points_balance' => 10000, // Set the points balance in the database field
        ]);

        // Set a known initial points value using the repository to ensure cache consistency
        $userRepository = $this->app->make(UserRepository::class);
        $userId = new UserId($user->id);
        $initialPoints = 10000; // Set a known value
        $userRepository->savePointsAndRank($userId, $initialPoints, $initialPoints, 'gold');
        
        // Debug: Check what's actually in the database
        \Log::info('Test setup - after savePointsAndRank', [
            'user_id' => $user->id,
            'db_points_balance' => \DB::table('users')->where('id', $user->id)->value('points_balance'),
            'db_meta_points' => \DB::table('users')->where('id', $user->id)->value('meta'),
        ]);
        
        // Instead of refresh(), re-query the user from the database
        $user = User::find($user->id);
        
        // Debug: Check what's actually in the database after re-querying
        $dbPointsBalance = \DB::table('users')->where('id', $user->id)->value('points_balance');
        $dbMeta = \DB::table('users')->where('id', $user->id)->value('meta');
        \Log::info('Test setup - after re-query from DB', [
            'user_id' => $user->id,
            'db_points_balance' => $dbPointsBalance,
            'db_meta' => $dbMeta,
        ]);
        
        // Debug: Check what the UserRepository thinks the points are
        $repoPoints = $userRepository->getPointsBalance($userId);
        \Log::info('Test setup - after re-query', [
            'user_id' => $user->id,
            'user_points_balance_raw' => $user->getAttribute('points_balance'),  // Raw attribute access
            'user_points_balance_accessor' => $user->points_balance,  // Accessor access
            'user_meta_raw' => $user->getAttribute('meta'),  // Raw attribute access
            'user_meta_accessor' => $user->meta,  // Accessor access
            'repository_points_balance' => $repoPoints,
            'user_model_points_balance_db_direct' => \DB::table('users')->where('id', $user->id)->value('points_balance'),  // Direct DB query
        ]);
        
        $expectedFinalPoints = $initialPoints - $product->points_cost;

        // ACT
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/actions/redeem', [
            'product_id' => $product->id, // Using the specific product we created
            'shipping_details' => [
                'first_name' => 'John', 'last_name' => 'Doe', 'address_1' => '123 Test St',
                'city' => 'Test City', 'state' => 'TS', 'postcode' => '12345'
            ]
        ]);

        // ASSERT
        $response->assertStatus(200);
        $response->assertJsonPath('new_points_balance', $expectedFinalPoints);

        // Use direct database check since Laravel's JSON syntax might be different
        $updatedUser = \App\Models\User::find($user->id);
        $this->assertEquals($expectedFinalPoints, $updatedUser->meta['_canna_points_balance'] ?? null);

        // Check that an order was created for the user
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
        ]);
        
        // Check that an order item was created with the correct product
        $order = \App\Models\Order::where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
        ]);
    }
}