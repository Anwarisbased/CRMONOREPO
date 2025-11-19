<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Enums\OrderStatus;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderService = app(OrderService::class);
    }

    #[Test]
    public function it_creates_an_order_and_order_item_within_a_transaction(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'points_cost' => 100
        ]);

        $shippingDetails = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'address_1' => '123 Main St',
            'city' => 'Anytown',
            'state' => 'CA',
            'postcode' => '12345',
            'country' => 'US'
        ];

        $order = $this->orderService->createOrderFromRedemption($user, $product, $shippingDetails);

        // Check that the order was created with correct user_id and points_cost
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'points_cost' => $product->points_cost,
            'is_canna_redemption' => true,
        ]);

        // Find the order to get its ID for checking the order item
        $orderRecord = Order::where('user_id', $user->id)->first();

        // Check that the order item was created with correct order_id and product_id
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderRecord->id,
            'product_id' => $product->id,
        ]);
    }
}