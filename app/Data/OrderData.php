<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class OrderData extends Data
{
    public function __construct(
        public int $id,
        #[MapName('order_number')]
        public string $orderNumber,
        public string $status,
        #[MapName('status_display')]
        public string $statusDisplay,
        #[MapName('points_cost')]
        public int $pointsCost,
        public ?array $items = [],
        #[MapName('shipping_address')]
        public ?array $shippingAddress = null,
        #[MapName('tracking_number')]
        public ?string $trackingNumber = null,
        #[MapName('shipped_at')]
        public ?string $shippedAt = null,
        #[MapName('delivered_at')]
        public ?string $deliveredAt = null,
        #[MapName('created_at')]
        public ?string $createdAt = null,
        #[MapName('updated_at')]
        public ?string $updatedAt = null,
        #[MapName('is_canna_redemption')]
        public ?bool $isCannaRedemption = null,
        public ?string $notes = null,
        #[MapName('meta_data')]
        public ?array $metaData = [],
    ) {}

    public static function fromModel(\App\Models\Order $order): self
    {
        try {
            return new self(
                id: $order->id,
                orderNumber: $order->order_number,
                status: $order->status->value,
                statusDisplay: ucfirst($order->status->value),
                pointsCost: $order->points_cost,
                items: $order->items->map(function (\App\Models\OrderItem $item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'product_sku' => $item->product_sku,
                        'quantity' => $item->quantity,
                        'points_value' => $item->points_value,
                        'product_image' => ! empty($item->rewardItem->image_urls) ? ($item->rewardItem->image_urls[0]['url'] ?? $item->rewardItem->image_urls[0] ?? null) : null,
                    ];
                })->toArray(),
                shippingAddress: [
                    'first_name' => $order->shipping_first_name,
                    'last_name' => $order->shipping_last_name,
                    'address_1' => $order->shipping_address_1,
                    'address_2' => $order->shipping_address_2,
                    'city' => $order->shipping_city,
                    'state' => $order->shipping_state,
                    'postcode' => $order->shipping_postcode,
                    'country' => $order->shipping_country,
                    'phone' => $order->shipping_phone,
                ],
                trackingNumber: $order->tracking_number,
                shippedAt: $order->shipped_at,
                deliveredAt: $order->delivered_at,
                createdAt: $order->created_at->toIso8601String(),
                updatedAt: $order->updated_at->toIso8601String(),
                isCannaRedemption: $order->is_canna_redemption,
                notes: $order->notes,
                metaData: $order->meta_data,
            );
        } catch (\Throwable $e) {
            throw new \App\Exceptions\DataTransformationException(
                \App\Models\Order::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
