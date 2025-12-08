<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Models\Order;
use App\Data\OrderData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    /**
     * List user's orders
     */
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items.product')
            ->latest()
            ->paginate(15);

        // Spatie Data automatically formats this paginator into { data: [...], meta: {...}, links: {...} }
        return OrderData::collect($orders);
    }

    /**
     * Show a specific order
     */
    public function show(Order $order)
    {
        Gate::authorize('view', $order);
        $order->load('items.product');
        return OrderData::from($order);
    }

    /**
     * Return tracking information for an order
     */
    public function tracking(Order $order)
    {
        // Ensure the authenticated user can view this order
        Gate::authorize('view', $order);

        return response()->json([
            'trackingNumber' => $order->tracking_number,
        ]);
    }
}