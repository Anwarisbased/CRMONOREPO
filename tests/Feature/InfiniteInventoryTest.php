<?php

namespace Tests\Feature;

use App\Models\RewardItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Data\Catalog\ProductData;
use App\Data\Catalog\ProductVariantData;
use App\Services\RedemptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfiniteInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_is_always_in_stock()
    {
        $product = RewardItem::factory()->create([
            // Even if we had a stock column and set it to 0, or if variants sum to 0
            'is_active' => true,
        ]);

        // Ensure no variants exist initially
        $this->assertEquals(0, $product->variants()->count());

        // Model check
        $this->assertTrue($product->isInStock(), 'Product should be in stock even with no variants/stock');

        // Data object check
        $productData = ProductData::fromModel($product);
        $this->assertTrue($productData->isInStock, 'ProductData should report in stock');
    }

    public function test_variant_is_always_in_stock()
    {
        $product = RewardItem::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock_quantity' => 0, // Explicitly 0
        ]);

        // Model accessor check
        $this->assertTrue($variant->is_stocked, 'Variant accessor should return true even with 0 stock');

        // Data object check
        $variantData = ProductVariantData::fromModel($variant);
        $this->assertTrue($variantData->isStocked, 'VariantData should report in stock');
        $this->assertEquals(9999, $variantData->stockQuantity, 'VariantData should report dummy high stock');
    }

    public function test_redemption_allows_zero_stock_variant()
    {
        // Setup
        $user = User::factory()->create(['points_balance' => 1000]);
        $product = RewardItem::factory()->create(['points_cost' => 100]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock_quantity' => 0, // Out of stock normally
            'points_cost' => 100,
        ]);

        // Service
        $redemptionService = app(RedemptionService::class);

        // Attempt redemption
        $order = $redemptionService->processRedemption(
            $user,
            $product->id,
            [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'address_1' => '123 Main St',
                'city' => 'New York',
                'state' => 'NY',
                'postcode' => '10001',
                'country' => 'US',
                'phone' => '555-1234',
            ],
            $variant->id
        );

        // Assertions
        $this->assertNotNull($order);
        $this->assertEquals('processing', $order->status->value);

        // Verify stock was NOT decremented (it should stay 0 or go negative if we allowed it,
        // but our logic just ignores it. The original code decremented, our new code does NOT decrement)
        $this->assertEquals(0, $variant->fresh()->stock_quantity);
    }
}
