<?php

namespace App\Services;

use App\Events\WishlistUpdated;
use App\Models\ProductVariant;
use App\Models\RewardItem;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Collection;

class WishlistService
{
    public function getUserWishlist(User $user): Collection
    {
        return Wishlist::with(['product', 'variant'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Toggles an item in the wishlist.
     * Returns TRUE if added, FALSE if removed.
     */
    public function toggleItem(User $user, int $productId, ?int $variantId = null): bool
    {
        // 1. Check if exists
        $existing = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->where('product_variant_id', $variantId)
            ->first();

        $product = RewardItem::findOrFail($productId);
        $variant = $variantId ? ProductVariant::find($variantId) : null;

        // FIX: Ensure variant belongs to product
        if ($variantId && (! $variant || $variant->product_id !== $productId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'variant_id' => 'The selected variant does not belong to this product.',
            ]);
        }

        // Build context for the Event (Snapshot of data at time of action)
        $context = [
            'product_name' => $product->name,
            'category' => $product->category->name ?? 'Uncategorized',
            'points_cost' => $variant ? $variant->effective_points_cost : $product->points_cost,
            'variant_name' => $variant ? $variant->display_name : null,
        ];

        if ($existing) {
            // REMOVE
            $existing->delete();

            event(new WishlistUpdated($user, $product, $variant, 'removed', $context));

            return false; // Removed
        } else {
            // ADD
            Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
            ]);

            event(new WishlistUpdated($user, $product, $variant, 'added', $context));

            return true; // Added
        }
    }

    /**
     * Rapid check for the frontend "Heart" icon state
     */
    public function checkStatus(User $user, int $productId, ?int $variantId = null): bool
    {
        $query = Wishlist::where('user_id', $user->id)
            ->where('product_id', $productId);

        if ($variantId) {
            $query->where('product_variant_id', $variantId);
        }

        return $query->exists();
    }
}
