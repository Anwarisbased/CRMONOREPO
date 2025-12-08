<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CartItemData extends Data
{
    public function __construct(
        public int $id,
        #[MapName('product_id')]
        public int $productId,
        #[MapName('product_name')]
        public string $productName,
        #[MapName('variant_name')]
        public ?string $variantName,
        #[MapName('image_url')]
        public ?string $imageUrl,
        public int $quantity,
        #[MapName('points_per_unit')]
        public int $pointsPerUnit,
        #[MapName('total_points')]
        public int $totalPoints,
    ) {}

    public static function fromModel(\App\Models\CartItem $item): self
    {
        try {
            if (! $item->product) {
                throw new DataTransformationException(
                    \App\Models\CartItem::class,
                    self::class,
                    "Product relation is missing for cart item ID: {$item->id}"
                );
            }

            // Get product image URL from the first image in the array if available
            $imageUrl = null;
            $product = $item->product;
            $variant = $item->variant;

            if ($product && isset($product->image_urls) && ! empty($product->image_urls) && is_array($product->image_urls)) {
                $firstImage = $product->image_urls[0] ?? null;
                if ($firstImage) {
                    $imageUrl = $firstImage['thumbnail'] ?? $firstImage['url'] ?? null;
                }
            }

            return new self(
                id: $item->id,
                productId: $item->product_id,
                productName: $product->name ?? 'Unknown Product',
                variantName: $variant ? ($variant->display_name ?? null) : null,
                imageUrl: $imageUrl,
                quantity: $item->quantity,
                pointsPerUnit: $item->points_per_unit,
                totalPoints: $item->total_points,
            );
        } catch (\Throwable $e) {
            throw new DataTransformationException(
                \App\Models\CartItem::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
