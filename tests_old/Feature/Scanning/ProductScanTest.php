<?php

namespace Tests\Feature\Scanning;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\RewardCode;
use App\Events\FirstProductScanned;
use App\Events\StandardProductScanned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set up a user for testing
        $this->user = User::factory()->create([
            'points_balance' => 0,
            'lifetime_points' => 0
        ]);
    }

    public function test_scan_returns_202_accepted_for_a_valid_code(): void
    {
        $product = Product::factory()->create([
            'base_points' => 100
        ]);
        
        $rewardCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false,
            'code' => 'VALID_TEST_CODE'
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
                         ->postJson('/api/v1/actions/claim', [
                             'code' => 'VALID_TEST_CODE'
                         ]);

        $response->assertStatus(202)
                 ->assertJson([
                     'message' => 'Scan accepted for processing.'
                 ]);
    }

    public function test_scan_fails_with_422_for_an_already_used_code(): void
    {
        $product = Product::factory()->create([
            'base_points' => 100
        ]);
        
        $usedCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => true, // Mark as used
            'code' => 'USED_TEST_CODE'
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
                         ->postJson('/api/v1/actions/claim', [
                             'code' => 'USED_TEST_CODE'
                         ]);

        $response->assertStatus(422)
                 ->assertJson([
                     'message' => 'This code is invalid or has already been used.'
                 ]);
    }

    public function test_scan_fails_with_422_for_a_non_existent_code(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
                         ->postJson('/api/v1/actions/claim', [
                             'code' => 'NONEXISTENT_CODE'
                         ]);

        $response->assertStatus(422)
                 ->assertJson([
                     'message' => 'This code is invalid or has already been used.'
                 ]);
    }

    public function test_scan_dispatches_first_product_scanned_event(): void
    {
        Event::fake();

        $product = Product::factory()->create([
            'base_points' => 100
        ]);
        
        $rewardCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false,
            'code' => 'FIRST_SCAN_CODE'
        ]);

       $this->actingAs($this->user, 'sanctum')
           ->postJson('/api/v1/actions/claim', [
                 'code' => 'FIRST_SCAN_CODE'
             ]);

        Event::assertDispatched(FirstProductScanned::class);
        Event::assertNotDispatched(StandardProductScanned::class);
    }

    public function test_scan_dispatches_standard_product_scanned_event(): void
    {
        Event::fake();

        // First, let's record a previous scan for this user
        \App\Models\ActionLog::create([
            'user_id' => $this->user->id,
            'action_type' => 'scan',
            'object_id' => 1,
            'meta_data' => null,
            'result' => true,
            'created_at' => now()->subDay(),
        ]);

        $product = Product::factory()->create([
            'base_points' => 100
        ]);
        
        $rewardCode = RewardCode::factory()->create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'is_used' => false,
            'code' => 'STANDARD_SCAN_CODE'
        ]);

       $this->actingAs($this->user, 'sanctum')
           ->postJson('/api/v1/actions/claim', [
                 'code' => 'STANDARD_SCAN_CODE'
             ]);

        Event::assertDispatched(StandardProductScanned::class);
        Event::assertNotDispatched(FirstProductScanned::class);
    }
}