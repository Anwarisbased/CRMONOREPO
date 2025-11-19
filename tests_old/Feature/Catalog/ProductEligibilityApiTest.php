<?php

namespace Tests\Feature\Catalog;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Product;
use App\Models\Rank;

class ProductEligibilityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_sees_no_eligibility_data(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'points_cost' => 100,
            'is_active' => true,
        ]);

    $response = $this->getJson("/api/v1/catalog/products/{$product->id}");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        
        // For unauthenticated users, eligibility should be null or not present
        $this->assertArrayNotHasKey('eligibility', $responseData);
    }

    public function test_authenticated_user_sees_eligibility_data(): void
    {
        $user = User::factory()->create(['points_balance' => 1000]);
        
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'points_cost' => 100,
            'is_active' => true,
        ]);

    $response = $this->actingAs($user, 'sanctum')
             ->getJson("/api/v1/catalog/products/{$product->id}");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        
        // For authenticated users, eligibility data should exist
        $this->assertArrayHasKey('eligibility', $responseData);
        $this->assertIsArray($responseData['eligibility']);
        $this->assertArrayHasKey('is_eligible', $responseData['eligibility']);
        $this->assertArrayHasKey('reasons', $responseData['eligibility']);
        $this->assertArrayHasKey('eligible_for_free_claim', $responseData['eligibility']);
    }

    public function test_api_shows_ineligible_for_user_with_insufficient_points(): void
    {
        $user = User::factory()->create(['points_balance' => 50]); // Low points
        
        $expensiveProduct = Product::create([
            'name' => 'Expensive Product',
            'sku' => 'EXP-001',
            'points_cost' => 1000, // More than user has
            'is_active' => true,
        ]);

    $response = $this->actingAs($user, 'sanctum')
             ->getJson("/api/v1/catalog/products/{$expensiveProduct->id}");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        
        // Check that eligibility data is present and shows ineligibility
        $this->assertArrayHasKey('eligibility', $responseData);
        $this->assertFalse($responseData['eligibility']['is_eligible']);
        $this->assertContains('insufficient_points', $responseData['eligibility']['reasons']);
    }
}