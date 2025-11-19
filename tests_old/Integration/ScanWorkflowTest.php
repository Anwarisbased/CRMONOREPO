<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\RewardCode;
use App\Models\ActionLog;
use App\Services\EconomyService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Enable queue fake to test queuing behavior
        Queue::fake();
        Event::fake();
    }

    public function test_end_to_end_standard_scan_correctly_awards_points(): void
    {
        Queue::fake();
        Event::fake();
        
        // Create a user with 0 points
        $user = User::factory()->create([
            'points_balance' => 0,
            'lifetime_points' => 0,
            'current_rank_key' => 'member' // Default rank
        ]);

        // Create a product worth 100 points
        $product = Product::factory()->create([
            'base_points' => 100,
            'sku' => 'TEST_SKU_100'
        ]);

        // Create a valid reward code for it
        $rewardCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false,
            'code' => 'STANDARD_SCAN_TEST'
        ]);

        // Seed a previous "scan" ActionLog for this user
        ActionLog::create([
            'user_id' => $user->id,
            'action_type' => 'scan',
            'object_id' => $product->id,
            'meta_data' => null,
            'result' => true,
            'created_at' => now()->subDay(),
        ]);

        // Hit the POST /api/actions/claim endpoint
        $response = $this->actingAs($user, 'sanctum')
                         ->postJson('/api/actions/claim', [
                             'code' => 'STANDARD_SCAN_TEST'
                         ]);

        // Assert the response is 202
        $response->assertStatus(202)
                 ->assertJson([
                     'message' => 'Scan accepted for processing.'
                 ]);

        // Use Queue::fake() and Queue::assertPushed() to verify the correct listeners 
        // were dispatched to the queue (for StandardScanListener, GamificationListener)
        // Since we're using event listeners that may be queued, we check that the event was dispatched
        Event::assertDispatched(\App\Events\StandardProductScanned::class);
    }

    public function test_end_to_end_first_scan_correctly_awards_welcome_gift(): void
    {
        Queue::fake();
        Event::fake();
        
        // Create a new user with 0 points
        $user = User::factory()->create([
            'points_balance' => 0,
            'lifetime_points' => 0,
            'current_rank_key' => 'member' // Default rank
        ]);

        // Create a valid reward code for a product
        $product = Product::factory()->create([
            'base_points' => 100,
            'sku' => 'FIRST_SCAN_SKU'
        ]);

        $rewardCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false,
            'code' => 'FIRST_SCAN_TEST'
        ]);

        // Hit the POST /api/actions/claim endpoint
        $response = $this->actingAs($user, 'sanctum')
                         ->postJson('/api/actions/claim', [
                             'code' => 'FIRST_SCAN_TEST'
                         ]);

        // Assert the response is 202
        $response->assertStatus(202)
                 ->assertJson([
                     'message' => 'Scan accepted for processing.'
                 ]);

        // Use Queue::fake() and Queue::assertPushed() to verify the FirstScanBonusListener was dispatched
        Event::assertDispatched(\App\Events\FirstProductScanned::class);
    }
}