<?php

namespace App\Services;

use App\Data\OrderData;
use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RewardItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct() {}

    /**
     * Creates an order from a reward item redemption.
     *
     * @param  User  $user  The user making the redemption
     * @param  RewardItem  $rewardItem  The reward item being redeemed
     * @param  array  $shippingDetails  Shipping details for the order
     * @param  \App\Models\ProductVariant|null  $variant  The product variant (if applicable)
     * @return Order The newly created order
     */
    public function createOrderFromRedemption(User $user, RewardItem $rewardItem, array $shippingDetails, ?\App\Models\ProductVariant $variant = null): Order
    {
        return DB::transaction(function () use ($user, $rewardItem, $shippingDetails, $variant) {
            // Get default address for fallback
            $defaultAddress = $user->defaultAddress;

            // Create the Order record with status: 'processing' and populate all the snapshot data
            $order = new Order;
            $order->user_id = $user->id;
            $order->status = OrderStatus::PROCESSING;
            $order->points_cost = $rewardItem->points_cost;

            // Populate shipping details with fallbacks to default address. Use standard access, not nullsafe.
            $order->shipping_first_name = $shippingDetails['first_name'] ?? ($defaultAddress->first_name ?? $user->first_name ?? 'N/A');
            $order->shipping_last_name = $shippingDetails['last_name'] ?? ($defaultAddress->last_name ?? $user->last_name ?? 'N/A');
            $order->shipping_address_1 = $shippingDetails['address_1'] ?? ($defaultAddress->address_1 ?? 'N/A');
            $order->shipping_address_2 = $shippingDetails['address_2'] ?? ($defaultAddress->address_2 ?? null);
            $order->shipping_city = $shippingDetails['city'] ?? ($defaultAddress->city ?? 'N/A');
            $order->shipping_state = $shippingDetails['state'] ?? ($defaultAddress->state ?? 'N/A');
            $order->shipping_postcode = $shippingDetails['postcode'] ?? ($defaultAddress->postal_code ?? 'N/A');
            $order->shipping_country = $shippingDetails['country'] ?? ($defaultAddress->country ?? 'US');
            $order->shipping_phone = $shippingDetails['phone'] ?? ($defaultAddress->phone ?? $user->phone_number ?? null);

            $order->is_canna_redemption = true;
            $order->notes = 'Redeemed with CannaRewards points.';
            $order->save();

            // Create the associated OrderItem record, linking the order to the reward item
            $orderItem = new \App\Models\OrderItem;
            $orderItem->order_id = $order->id;
            $orderItem->product_id = $rewardItem->id; // Keeping column name product_id for now

            // Include variant details in product name if variant exists
            $orderItem->product_name = $variant ? "{$rewardItem->name} ({$variant->display_name})" : $rewardItem->name;
            $orderItem->product_sku = $variant ? $variant->sku : $rewardItem->sku;
            $orderItem->quantity = 1; // Always 1 for points-only redemptions
            $orderItem->points_value = $rewardItem->points_cost;

            // Store variant metadata if variant exists
            if ($variant) {
                $orderItem->meta_data = [
                    'variant_id' => $variant->id,
                    'size' => $variant->size ?? null,
                    'color' => $variant->color ?? null,
                ];
            }

            $orderItem->save();

            // Update the user's default shipping address via AddressService if it's different
            $this->updateUserShippingAddress($user, $shippingDetails);

            return $order;
        });
    }

    /**
     * Updates the user's shipping address via AddressService
     * This method is deprecated - address updates should go through AddressService
     *
     * @param  User  $user  The user to update
     * @param  array  $shippingDetails  The new shipping details
     *
     * @deprecated Use AddressService directly
     */
    private function updateUserShippingAddress(User $user, array $shippingDetails): void
    {
        // This method kept for backward compatibility but does nothing
        // Address updates should be handled by AddressService
        // The order already captures the shipping snapshot, which is what matters
    }

    /**
     * Updates the status of an order.
     *
     * @param  \App\Models\Order  $order  The order to update
     * @param  \App\Enums\OrderStatus  $newStatus  The new status for the order
     * @param  string|null  $trackingNumber  The tracking number for the order (optional)
     * @return Order The updated order
     */
    public function updateOrderStatus(Order $order, OrderStatus $newStatus, ?string $trackingNumber = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $trackingNumber) {
            // FIX: Lock the row to prevent race conditions on concurrent updates
            $order = Order::where('id', $order->id)->lockForUpdate()->first();

            $oldStatus = $order->status;

            // Check status AFTER lock to prevent double refunds
            if ($newStatus === OrderStatus::CANCELLED && $oldStatus !== OrderStatus::CANCELLED) {
                if ($order->points_cost > 0 && $order->user) {
                    // Refund points to user
                    app(\App\Services\EconomyService::class)->grantPoints(
                        $order->user,
                        $order->points_cost,
                        "Refund for Order #{$order->order_number}"
                    );
                }
            }

            $order->status = $newStatus;

            $order->tracking_number = $trackingNumber;

            if ($newStatus->value === 'shipped' && ! $order->shipped_at) {
                $order->shipped_at = now();
            }

            if ($newStatus->value === 'delivered' && ! $order->delivered_at) {
                $order->delivered_at = now();
            }

            $result = $order->save();

            if ($result) {
                // Fire event - Pass explicit strings for old/new status values
                event(new OrderStatusChanged($order, $oldStatus->value, $newStatus->value));

                // Send notification to user
                if (in_array($newStatus->value, ['shipped', 'delivered'])) {
                    $order->user->notify(new \App\Notifications\OrderStatusUpdateNotification($order));
                }
            }

            return $order;
        });
    }

    /**
     * Gets user orders with pagination.
     *
     * @param  \App\Models\User  $user  The user whose orders to retrieve
     * @param  int  $limit  The maximum number of orders to return per page (default 50)
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator The paginated orders
     */
    public function getUserOrders(User $user, int $limit = 50): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Order::redemptions()
            ->byUser($user)
            ->with('items.product')
            ->orderBy('created_at', 'desc')
            ->paginate($limit);
    }

    public function getOrderDetails(User $user, int $orderId): Order
    {
        $order = Order::redemptions()
            ->byUser($user)
            ->with('items.product')
            ->findOrFail($orderId);

        return $order;
    }

    /**
     * Gets the details of a specific order for a user as an OrderData object.
     *
     * @param  \App\Models\User  $user  The user whose order to retrieve
     * @param  int  $orderId  The ID of the order to retrieve
     * @return \App\Data\OrderData The order details as a data object
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If order is not found
     */
    public function getOrderDetailsData(User $user, int $orderId): OrderData
    {
        $order = $this->getOrderDetails($user, $orderId);

        return OrderData::fromModel($order);
    }

    /**
     * Gets user orders as OrderData objects.
     *
     * @param  \App\Models\User  $user  The user whose orders to retrieve
     * @param  int  $limit  The maximum number of orders to return (default 50)
     * @return \Illuminate\Support\Collection The collection of order data objects
     */
    public function getUserOrdersData(User $user, int $limit = 50): \Illuminate\Support\Collection
    {
        $orders = Order::where('user_id', $user->id)
            ->where('is_canna_redemption', true)
            ->with('items.product') // Load the related items and products
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $formatted_orders = [];
        foreach ($orders as $order) {
            // Get the first (and typically only) item to get image URL and name
            $firstItem = $order->items->first();
            $product = $firstItem ? $firstItem->product : null;
            $image_url = $product ? $product->get_image() : '/images/placeholder.png';
            $product_name = $firstItem ? $firstItem->product_name : 'Unknown Product';

            // Create a simplified OrderData object with the required fields
            $orderData = new \App\Data\OrderData(
                id: $order->id,
                orderNumber: $order->order_number,
                status: $order->status->value,
                statusDisplay: ucfirst($order->status->value),
                pointsCost: $order->points_cost,
                items: [['product_name' => $product_name]],
                trackingNumber: $order->tracking_number,
                shippedAt: $order->shipped_at,
                deliveredAt: $order->delivered_at,
                createdAt: $order->created_at->format('Y-m-d'),
                updatedAt: $order->updated_at,
                isCannaRedemption: $order->is_canna_redemption,
            );

            $formatted_orders[] = $orderData;
        }

        return collect($formatted_orders);
    }
}
