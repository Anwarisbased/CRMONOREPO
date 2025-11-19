<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Http\Requests\Api\AddToCartRequest;
use App\Data\CartData;
use App\Exceptions\InsufficientStockException;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cartService) {}

    /**
     * Get the user's active cart
     */
    public function index(Request $request)
    {
        $cart = $this->cartService->getActiveCart($request->user());
        
        return CartData::fromModel($cart);
    }

    /**
     * Add an item to the user's cart
     */
    public function store(AddToCartRequest $request)
    {
        try {
            $productId = $request->input('product_id');
            $variantId = $request->input('variant_id');
            $quantity = $request->input('quantity', 1);

            $cart = $this->cartService->addItem($request->user(), $productId, $variantId, $quantity);

            return CartData::fromModel($cart);
        } catch (InsufficientStockException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Update an item's quantity in the cart
     */
    public function update(Request $request, int $itemId)
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:0']
        ]);

        $quantity = $request->input('quantity');
        
        $cart = $this->cartService->updateItemQuantity($request->user(), $itemId, $quantity);
        
        return CartData::fromModel($cart);
    }

    /**
     * Remove an item from the cart
     */
    public function destroy(Request $request, int $itemId)
    {
        $cart = $this->cartService->removeItem($request->user(), $itemId);
        
        return CartData::fromModel($cart);
    }
}