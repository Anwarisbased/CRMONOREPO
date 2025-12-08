<?php

namespace App\Data\Wishlist;

use App\Models\Wishlist;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class WishlistItemData extends Data
{
    public function __construct(
        public int $id, // The wishlist record ID
        public int $productId,
        public string $productName,
        public ?string $variantName, // e.g. "Small / Black"
        public ?string $imageUrl,
        public int $pointsCost,
        public bool $isInStock,
        public string $addedAt
    ) {}

    public static function fromModel(Wishlist $item): self
    {
        $product = $item->product;
        $variant = $item->variant;

        // Determine image (Variant specific image -> Product image -> Fallback)
        $imageUrl = null;
        if ($product && ! empty($product->image_urls) && is_array($product->image_urls)) {
            $firstImage = $product->image_urls[0] ?? null;
            if ($firstImage) {
                $imageUrl = $firstImage['thumbnail'] ?? $firstImage['url'] ?? null;
            }
        }

        // Determine stock
        $stock = $variant ? ($variant->stock_quantity ?? 0) : 100; // Default to available if generic product

        return new self(
            id: $item->id,
            productId: $product ? $product->id : 0,
            productName: $product ? $product->name : 'Unknown Product',
            variantName: $variant ? $variant->display_name : null,
            imageUrl: $imageUrl,
            pointsCost: $variant ? ($variant->effective_points_cost ?? 0) : ($product ? $product->points_cost : 0),
            isInStock: $stock > 0,
            addedAt: $item->created_at->toIso8601String()
        );
    }
}
