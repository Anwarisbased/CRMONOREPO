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
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * List user's orders
     */
    public function index(Request $request)
    {
        // Fetch paginated orders for the authenticated user
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items.product')
            ->latest()
            ->paginate(15);
            
        // Manually construct the paginated response structure to match expected format
        return response()->json([
            'data' => $orders->getCollection()->map(function ($order) {
                return OrderData::from($order);
            })->toArray(),
            'links' => [
                'first' => $orders->url(1),
                'last' => $orders->url($orders->lastPage()),
                'prev' => $orders->previousPageUrl(),
                'next' => $orders->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $orders->currentPage(),
                'from' => $orders->firstItem(),
                'last_page' => $orders->lastPage(),
                'path' => $orders->path(),
                'per_page' => $orders->perPage(),
                'to' => $orders->lastItem(),
                'total' => $orders->total(),
            ]
        ]);
    }

    /**
     * Show a specific order
     */
    public function show(Order $order)
    {
        // Authorization: Uses a Gate or Policy to check if user can view this order
        Gate::authorize('view', $order);
        
        // Eager loads relationships
        $order->load('items.product');
        
        // Returns a single resource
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