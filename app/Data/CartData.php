<?php

namespace App\Data;

use App\Exceptions\DataTransformationException;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CartData extends Data
{
    /**
     * @param  CartItemData[]  $items
     */
    public function __construct(
        public int $id,
        #[MapName('total_points')]
        public int $totalPoints,
        #[MapName('item_count')]
        public int $itemCount,
        public array $items,
    ) {}

    public static function fromModel(\App\Models\Cart $cart): self
    {
        try {
            $cartItems = $cart->items->map(function ($item) {
                /** @var \App\Models\CartItem $item */
                return CartItemData::fromModel($item);
            })->toArray(); // Convert to array as needed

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
