<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WishlistService;
use App\Data\Wishlist\WishlistItemData;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlistService) {}

    public function index(Request $request)
    {
        $items = $this->wishlistService->getUserWishlist($request->user());
        return WishlistItemData::collect($items);
    }

    public function toggle(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'variant_id' => 'nullable|integer|exists:product_variants,id'
        ]);

        $isWishlisted = $this->wishlistService->toggleItem(
            $request->user(),
            $request->input('product_id'),
            $request->input('variant_id')
        );

        return response()->json([
            'in_wishlist' => $isWishlisted,
            'message' => $isWishlisted ? 'Saved to wishlist' : 'Removed from wishlist'
        ]);
    }
    
    public function check(Request $request, int $productId)
    {
        // Optional variant check
        $variantId = $request->query('variant_id');
        
        $status = $this->wishlistService->checkStatus(
            $request->user(), 
            $productId, 
            $variantId ? (int)$variantId : null
        );
        
        return response()->json(['in_wishlist' => $status]);
    }
}