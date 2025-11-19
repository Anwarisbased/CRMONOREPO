<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CartItemData extends Data
{
    public function __construct(
        #[Validation(['integer', 'min:0'])]
        public int $id,
        #[MapName('product_id')]
        #[Validation(['integer', 'min:0'])]
        public int $productId,
        #[MapName('product_name')]
        #[Validation(['required', 'string', 'max:255'])]
        public string $productName,
        #[MapName('variant_name')]
        #[Validation(['nullable', 'string', 'max:255'])]
        public ?string $variantName,
        #[MapName('image_url')]
        #[Validation(['nullable', 'url', 'max:500'])]
        public ?string $imageUrl,
        #[Validation(['integer', 'min:1'])]
        public int $quantity,
        #[MapName('points_per_unit')]
        #[Validation(['integer', 'min:0'])]
        public int $pointsPerUnit,
        #[MapName('total_points')]
        #[Validation(['integer', 'min:0'])]
        public int $totalPoints,
    ) {
    }

    public static function fromModel(\App\Models\CartItem $item): self
    {
        try {
            if (!$item->product) {
                throw new DataTransformationException(
                    \App\Models\CartItem::class,
                    self::class,
                    "Product relation is missing for cart item ID: {$item->id}"
                );
            }

            // Get product image URL from the first image in the array if available
            $imageUrl = null;
            if (!empty($item->product->image_urls) && is_array($item->product->image_urls)) {
                $firstImage = $item->product->image_urls[0] ?? null;
                if ($firstImage) {
                    $imageUrl = $firstImage['thumbnail'] ?? $firstImage['url'] ?? null;
                }
            }

            return new self(
                id: $item->id,
                productId: $item->product_id,
                productName: $item->product->name,
                variantName: $item->variant?->display_name,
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