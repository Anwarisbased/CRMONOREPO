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
        return CartData::from(
            $this->cartService->getActiveCart($request->user())
        );
    }

    public function store(AddToCartRequest $request)
    {
        // Exceptions (InsufficientStock) are handled by Laravel's global handler 
        // or we can catch them here if we want specific 422 formatting.
        // Ideally, let the global handler return the error JSON.
        
        $cart = $this->cartService->addItem(
            $request->user(), 
            $request->input('product_id'), 
            $request->input('variant_id'), 
            $request->input('quantity', 1)
        );

        return CartData::from($cart);
    }

    public function update(Request $request, int $itemId)
    {
        $request->validate(['quantity' => 'required|integer|min:0']);
        
        $cart = $this->cartService->updateItemQuantity(
            $request->user(), 
            $itemId, 
            $request->input('quantity')
        );
        
        return CartData::from($cart);
    }

    public function destroy(Request $request, int $itemId)
    {
        $cart = $this->cartService->removeItem($request->user(), $itemId);
        return CartData::from($cart);
    }
}