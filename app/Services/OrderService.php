<?php

namespace App\Services;

use App\Domain\MetaKeys;
use App\Domain\ValueObjects\UserId;
use App\Domain\ValueObjects\ProductId;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Product;
use App\Enums\OrderStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Events\OrderStatusChanged;
use App\Data\OrderData;

class OrderService
{
    public function __construct()
    {
    }
    
    /**
     * Creates an order from a product redemption.
     *
     * @param User $user The user making the redemption
     * @param Product $product The product being redeemed
     * @param array $shippingDetails Shipping details for the order
     * @return Order The newly created order
     */
    public function createOrderFromRedemption(User $user, Product $product, array $shippingDetails): Order
    {
        return DB::transaction(function () use ($user, $product, $shippingDetails) {
            // Create the Order record with status: 'processing' and populate all the snapshot data
            $order = new Order();
            $order->user_id = $user->id;
            $order->status = OrderStatus::PROCESSING;
            $order->points_cost = $product->points_cost;
            
            // Populate shipping details with null coalescing fallbacks to prevent errors
            $order->shipping_first_name = $shippingDetails['first_name'] ?? $user->first_name ?? 'N/A';
            $order->shipping_last_name = $shippingDetails['last_name'] ?? $user->last_name ?? 'N/A';
            $order->shipping_address_1 = $shippingDetails['address_1'] ?? $user->address_1 ?? 'N/A';
            $order->shipping_address_2 = $shippingDetails['address_2'] ?? $user->address_2 ?? null;
            $order->shipping_city = $shippingDetails['city'] ?? $user->city ?? 'N/A';
            $order->shipping_state = $shippingDetails['state'] ?? $user->state ?? 'N/A';
            $order->shipping_postcode = $shippingDetails['postcode'] ?? $user->zip_code ?? 'N/A';
            $order->shipping_country = $shippingDetails['country'] ?? $user->country ?? 'US';
            $order->shipping_phone = $shippingDetails['phone'] ?? $user->phone ?? null;
            
            $order->is_canna_redemption = true;
            $order->save();
            
            // Create the associated OrderItem record, linking the order to the product
            $orderItem = new \App\Models\OrderItem();
            $orderItem->order_id = $order->id;
            $orderItem->product_id = $product->id;
            $orderItem->product_name = $product->name;
            $orderItem->quantity = 1; // Always 1 for points-only redemptions
            $orderItem->points_value = $product->points_cost;
            $orderItem->save();
            
            // Update the user's default shipping address via the UserRepository if it's different
            $this->updateUserShippingAddress($user, $shippingDetails);
            
            return $order;
        });
    }
    
    /**
     * Updates the user's shipping address if different from current
     *
     * @param User $user The user to update
     * @param array $shippingDetails The new shipping details
     * @return void
     */
    private function updateUserShippingAddress(User $user, array $shippingDetails): void
    {
        $user_meta = $user->meta ?: [];
        $currentShipping = $user_meta['shipping_address'] ?? [];
        
        $newShippingAddress = [
            'firstName' => $shippingDetails['first_name'] ?? $user->first_name ?? 'N/A',
            'lastName' => $shippingDetails['last_name'] ?? $user->last_name ?? 'N/A',
            'address1' => $shippingDetails['address_1'] ?? $user->address_1 ?? 'N/A',
            'city' => $shippingDetails['city'] ?? $user->city ?? 'N/A',
            'state' => $shippingDetails['state'] ?? $user->state ?? 'N/A',
            'zip' => $shippingDetails['postcode'] ?? $user->zip_code ?? 'N/A',
            'country' => $shippingDetails['country'] ?? $user->country ?? 'US',
            'phone' => $shippingDetails['phone'] ?? $user->phone ?? null,
        ];
        
        // Check if the shipping address is different from the user's current default
        if ($currentShipping !== $newShippingAddress) {
            $user->update([
                'meta' => array_merge($user_meta, [
                    'shipping_address' => $newShippingAddress,
                    'shipping_first_name' => $shippingDetails['first_name'] ?? $user->first_name ?? 'N/A',
                    'shipping_last_name' => $shippingDetails['last_name'] ?? $user->last_name ?? 'N/A',
                    'shipping_address_1' => $shippingDetails['address_1'] ?? $user->address_1 ?? 'N/A',
                    'shipping_city' => $shippingDetails['city'] ?? $user->city ?? 'N/A',
                    'shipping_state' => $shippingDetails['state'] ?? $user->state ?? 'N/A',
                    'shipping_postcode' => $shippingDetails['postcode'] ?? $user->zip_code ?? 'N/A',
                    'shipping_country' => $shippingDetails['country'] ?? $user->country ?? 'US',
                    'shipping_phone' => $shippingDetails['phone'] ?? $user->phone ?? null,
                ])
            ]);
        }
    }
    
    /**
     * Updates the status of an order.
     *
     * @param \App\Models\Order $order The order to update
     * @param \App\Enums\OrderStatus $newStatus The new status for the order
     * @param string|null $trackingNumber The tracking number for the order (optional)
     * @return Order The updated order
     */
    public function updateOrderStatus(Order $order, OrderStatus $newStatus, ?string $trackingNumber = null): Order
    {
        $oldStatus = $order->status;
        
        $newStatusValue = $newStatus->value;
        $order->status = $newStatusValue;
        
        $order->tracking_number = $trackingNumber;
        
        if ($newStatusValue === 'shipped' && !$order->shipped_at) {
            $order->shipped_at = now();
        }
        
        if ($newStatusValue === 'delivered' && !$order->delivered_at) {
            $order->delivered_at = now();
        }
        
        $result = $order->save();
        
        if ($result) {
            // Fire event
            event(new OrderStatusChanged($order, $oldStatus, $newStatusValue));
            
            // Send notification to user
            if (in_array($newStatusValue, ['shipped', 'delivered'])) {
                $order->user->notify(new \App\Notifications\OrderStatusUpdateNotification($order));
            }
        }
        
        return $order;
    }
    
    /**
     * Creates an order from a product redemption using the repository.
     *
     * @param \App\Domain\ValueObjects\UserId $userId The ID of the user making the redemption
     * @param \App\Domain\ValueObjects\ProductId $productId The ID of the product being redeemed
     * @param array $shippingDetails Shipping details for the order
     * @return int The ID of the created order
     * @throws \Exception If order creation fails
     */
    public function createFromRedemption(\App\Domain\ValueObjects\UserId $userId, \App\Domain\ValueObjects\ProductId $productId, array $shippingDetails = []): int
    {
        $product = Product::find($productId->toInt());
        if (!$product) {
            throw new \Exception("Could not find product with ID {$productId->toInt()} for redemption.");
        }
        
        try {
            // Create a new order record using the local Order model
            $order = new Order();
            $order->user_id = $userId->toInt();
            $order->points_cost = $product->points_cost ?? 0; // Redemptions use points
            $order->is_canna_redemption = true;
            $order->status = OrderStatus::PROCESSING->value; // Use the enum value explicitly
            
            // Parse and set shipping details to individual fields
            if (!empty($shippingDetails)) {
                $order->shipping_first_name = $shippingDetails['first_name'] ?? '';
                $order->shipping_last_name = $shippingDetails['last_name'] ?? '';
                $order->shipping_address_1 = $shippingDetails['address_1'] ?? '';
                $order->shipping_city = $shippingDetails['city'] ?? '';
                $order->shipping_state = $shippingDetails['state'] ?? '';
                $order->shipping_postcode = $shippingDetails['postcode'] ?? '';
                $order->shipping_country = $shippingDetails['country'] ?? 'US';
            }
            
            $order->save();
            
            if (!$order->id) {
                 throw new \Exception('Order creation failed, no ID returned.');
            }

            // Create the order item
            $orderItem = new OrderItem();
            $orderItem->order_id = $order->id;
            $orderItem->product_id = $productId->toInt();
            $orderItem->product_name = $product->name;
            $orderItem->product_sku = $product->sku ?? null;
            $orderItem->quantity = 1;
            $orderItem->points_value = $product->points_cost ?? 0;
            $orderItem->save();

            return $order->id;

        } catch (\Exception $e) {
            throw new \Exception('Exception during order creation process: ' . $e->getMessage());
        }
    }
    
    /**
     * Gets user orders with pagination.
     *
     * @param \App\Models\User $user The user whose orders to retrieve
     * @param int $limit The maximum number of orders to return per page (default 50)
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
     * @param \App\Models\User $user The user whose order to retrieve
     * @param int $orderId The ID of the order to retrieve
     * @return \App\Data\OrderData The order details as a data object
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
     * @param \App\Models\User $user The user whose orders to retrieve
     * @param int $limit The maximum number of orders to return (default 50)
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
                status: $order->status,
                statusDisplay: ucfirst($order->status),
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