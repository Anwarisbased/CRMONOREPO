<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CartData extends Data
{
    /**
     * @param CartItemData[] $items
     */
    public function __construct(
        #[Validation(['integer', 'min:0'])]
        public int $id,
        #[MapName('total_points')]
        #[Validation(['integer', 'min:0'])]
        public int $totalPoints,
        #[MapName('item_count')]
        #[Validation(['integer', 'min:0'])]
        public int $itemCount,
        #[Validation(['array'])]
        public array $items,
    ) {
    }

    public static function fromModel(\App\Models\Cart $cart): self
    {
        try {
            $cartItems = $cart->items->map(function ($item) {
                return CartItemData::fromModel($item);
            })->toArray();

            return new self(
                id: $cart->id,
                totalPoints: $cart->total_points,
                itemCount: $cart->item_count,
                items: $cartItems,
            );
        } catch (\Throwable $e) {
            throw new DataTransformationException(
                \App\Models\Cart::class,
                self::class,
                $e->getMessage()
            );
        }
    }
}