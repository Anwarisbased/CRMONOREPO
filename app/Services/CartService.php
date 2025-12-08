<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class CartService
{
    /**
     * Get or create the active cart for a user
     */
    public function getActiveCart(User $user): Cart
    {
        // FIX: Delete any expired carts for this user first
        Cart::where('user_id', $user->id)->where('expires_at', '<', now())->delete();

        // Now get or create a valid one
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
     * @throws Exception
     */
    public function addItem(User $user, int $productId, ?int $variantId = null, int $quantity = 1): Cart
    {
        return DB::transaction(function () use ($user, $productId, $variantId, $quantity) {
            $cart = $this->getActiveCart($user);
            $product = \App\Models\RewardItem::findOrFail($productId);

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

                // POD MODE: Skip stock validation for variant
                // No stock check needed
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
     */
    public function updateItemQuantity(User $user, int $itemId, int $quantity): Cart
    {
        $cart = $this->getActiveCart($user);
        $item = $cart->items()->where('id', $itemId)->firstOrFail();

        // POD MODE: Skip stock validation for update
        // No stock check needed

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
     */
    public function clearCart(User $user): void
    {
        $cart = $this->getActiveCart($user);

        $cart->items()->delete();

        $cart->touch();
    }
}
