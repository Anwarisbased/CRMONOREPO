<?php

namespace App\Services;

use App\Models\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Exceptions\InsufficientStockException;

class CartService
{
    /**
     * Get or create the active cart for a user
     *
     * @param User $user
     * @return Cart
     */
    public function getActiveCart(User $user): Cart
    {
        $cart = Cart::firstOrCreate(
            ['user_id' => $user->id],
            ['expires_at' => now()->addDays(30)]
        );

        $cart->load('items.product', 'items.variant');

        return $cart;
    }

    /**
     * Add an item to the user's cart
     *
     * @param User $user
     * @param int $productId
     * @param int|null $variantId
     * @param int $quantity
     * @return Cart
     * @throws Exception
     */
    public function addItem(User $user, int $productId, ?int $variantId = null, int $quantity = 1): Cart
    {
        return DB::transaction(function () use ($user, $productId, $variantId, $quantity) {
            $cart = $this->getActiveCart($user);
            $product = Product::findOrFail($productId);

            $pointsCost = $product->points_cost;
            $variant = null;

            if ($variantId) {
                $variant = ProductVariant::where('product_id', $productId)->findOrFail($variantId);
                $pointsCost = $variant->effective_points_cost;

                // Check if an item with the same product_id and product_variant_id already exists
                $existingItem = $cart->items()
                    ->where('product_id', $productId)
                    ->where('product_variant_id', $variantId)
                    ->first();

                // Compute the prospective total quantity for stock validation
                $prospectiveTotalQuantity = $quantity;
                if ($existingItem) {
                    $prospectiveTotalQuantity += $existingItem->quantity;
                }

                // Check stock
                if ($variant->stock_quantity < $prospectiveTotalQuantity) {
                    throw new InsufficientStockException("Insufficient stock for variant: {$variant->display_name}");
                }
            }

            // Check if an item with the same product_id and product_variant_id already exists
            $existingItem = $cart->items()
                ->where('product_id', $productId)
                ->where('product_variant_id', $variantId)
                ->first();

            if ($existingItem) {
                // Increment the quantity
                $existingItem->increment('quantity', $quantity);
            } else {
                // Create a new cart item
                $cart->items()->create([
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                    'quantity' => $quantity,
                    'points_per_unit' => $pointsCost,
                ]);
            }

            $cart->touch();

            return $cart->refresh();
        });
    }

    /**
     * Update the quantity of an item in the cart
     *
     * @param User $user
     * @param int $itemId
     * @param int $quantity
     * @return Cart
     */
    public function updateItemQuantity(User $user, int $itemId, int $quantity): Cart
    {
        $cart = $this->getActiveCart($user);
        $item = $cart->items()->where('id', $itemId)->firstOrFail();

        // Perform stock check if the item has an associated variant and the new quantity is positive
        if ($item->product_variant_id && $quantity > 0) {
            $variant = ProductVariant::findOrFail($item->product_variant_id);

            if ($variant->stock_quantity < $quantity) {
                throw new InsufficientStockException("Insufficient stock for variant: {$variant->display_name}");
            }
        }

        if ($quantity <= 0) {
            $item->delete();
        } else {
            $item->update(['quantity' => $quantity]);
        }

        $cart->touch();

        return $cart->refresh();
    }

    /**
     * Remove an item from the cart
     *
     * @param User $user
     * @param int $itemId
     * @return Cart
     */
    public function removeItem(User $user, int $itemId): Cart
    {
        $cart = $this->getActiveCart($user);

        $cart->items()->where('id', $itemId)->delete();

        $cart->touch();

        return $cart->refresh();
    }

    /**
     * Clear all items from the cart
     *
     * @param User $user
     * @return void
     */
    public function clearCart(User $user): void
    {
        $cart = $this->getActiveCart($user);

        $cart->items()->delete();

        $cart->touch();
    }
}