<?php

namespace App\Data\Catalog;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ProductVariantData extends Data
{
    public function __construct(
        #[Validation(['integer', 'min:0'])]
        public int $id,
        #[Validation(['nullable', 'string', 'max:255'])]
        public ?string $sku,
        #[Validation(['nullable', 'string', 'max:100'])]
        public ?string $size,
        #[Validation(['nullable', 'string', 'max:100'])]
        public ?string $color,
        #[Validation(['nullable', 'string', 'max:100'])]
        public ?string $material,
        #[MapName('stock_quantity')]
        #[Validation(['integer', 'min:0'])]
        public int $stockQuantity,
        #[MapName('points_cost')]
        #[Validation(['integer', 'min:0'])]
        public int $pointsCost,
        #[MapName('is_stocked')]
        #[Validation(['boolean'])]
        public bool $isStocked,
        #[MapName('display_name')]
        #[Validation(['string', 'max:255'])]
        public string $displayName,
    ) {
    }

    public static function fromModel(\App\Models\ProductVariant $variant): self
    {
        try {
            return new self(
                id: $variant->id,
                sku: $variant->sku,
                size: $variant->size,
                color: $variant->color,
                material: $variant->material,
                stockQuantity: $variant->stock_quantity,
                pointsCost: $variant->effective_points_cost,
                isStocked: $variant->stock_quantity > 0,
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