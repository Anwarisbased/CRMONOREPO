<?php

namespace App\Data\Catalog;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ProductVariantData extends Data
{
    public function __construct(
        public int $id,
        public ?string $sku,
        public ?string $size,
        public ?string $color,
        public ?string $material,
        #[MapName('stock_quantity')]
        public int $stockQuantity,
        #[MapName('points_cost')]
        public int $pointsCost,
        #[MapName('is_stocked')]
        public bool $isStocked,
        #[MapName('display_name')]
        public string $displayName,
    ) {}

    public static function fromModel(\App\Models\ProductVariant $variant): self
    {
        try {
            return new self(
                id: $variant->id,
                sku: $variant->sku,
                size: $variant->size,
                color: $variant->color,
                material: $variant->material,
                stockQuantity: 9999, // POD MODE: Dummy high number
                pointsCost: $variant->effective_points_cost,
                isStocked: true, // POD MODE: Always in stock
                displayName: $variant->display_name,
            );
        } catch (\Throwable $e) {
            throw new DataTransformationException(
                \App\Models\ProductVariant::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}
