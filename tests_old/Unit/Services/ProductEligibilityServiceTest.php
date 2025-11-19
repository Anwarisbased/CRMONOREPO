<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Rank;
use App\Services\ProductEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

class ProductEligibilityServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ProductEligibilityService $eligibilityService;
    protected User $user;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // Use the real service with real dependencies
        $this->eligibilityService = app(ProductEligibilityService::class);

        // Create a user
        $this->user = User::factory()->create(['points_balance' => 1000, 'lifetime_points' => 1000]);

        // Create a basic rank for the user
        Rank::create([
            'key' => 'member',
            'name' => 'Member',
            'points_required' => 0,
            'point_multiplier' => 1.0,
            'is_active' => true,
        ]);

        // Create a product
        $this->product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'points_cost' => 500,
            'is_active' => true,
        ]);
    }

    public function test_it_returns_eligible_if_user_can_afford_and_meets_rank(): void
    {
        // The user has 1000 points and the product costs 500 points
        $result = $this->eligibilityService->checkEligibility($this->user, $this->product);

        $this->assertTrue($result['is_eligible']);
        $this->assertEmpty($result['reasons']);
        $this->assertFalse($result['eligible_for_free_claim']);
    }

    public function test_it_returns_ineligible_for_insufficient_points(): void
    {
        // Create a user with insufficient points
        $lowPointsUser = User::factory()->create(['points_balance' => 100, 'lifetime_points' => 100]);

        // Create a product that costs more than the user has
        $expensiveProduct = Product::create([
            'name' => 'Expensive Product',
            'sku' => 'EXP-001',
            'points_cost' => 1500, // More than user's 100 points
            'is_active' => true,
        ]);

        $result = $this->eligibilityService->checkEligibility($lowPointsUser, $expensiveProduct);

        $this->assertFalse($result['is_eligible']);
        $this->assertContains('insufficient_points', $result['reasons']);
    }

    public function test_it_returns_ineligible_for_unmet_rank_requirement(): void
    {
        // Create a high rank that the user doesn't meet
        $highRank = Rank::create([
            'key' => 'gold',
            'name' => 'Gold',
            'points_required' => 2000, // Higher than user's lifetime points of 1000
            'point_multiplier' => 2.0,
            'is_active' => true,
        ]);

        // Create a product requiring the high rank
        $rankRestrictedProduct = Product::create([
            'name' => 'Gold Rank Product',
            'sku' => 'GOLD-001',
            'points_cost' => 500,
            'required_rank_key' => $highRank->key,
            'is_active' => true,
        ]);

        $result = $this->eligibilityService->checkEligibility($this->user, $rankRestrictedProduct);

        $this->assertFalse($result['is_eligible']);
        $this->assertContains('rank_requirement_not_met', $result['reasons']);
    }

    public function test_it_returns_eligible_if_no_rank_is_required(): void
    {
        // The default product we created has no rank requirement
        $result = $this->eligibilityService->checkEligibility($this->user, $this->product);

        $this->assertTrue($result['is_eligible']);
        // User has enough points (1000 >= 500)
        $this->assertEmpty($result['reasons']);
    }
}