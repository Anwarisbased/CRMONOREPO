<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RedeemRewardRequest;
use App\Services\RedemptionService;
use App\Data\OrderData;
use Illuminate\Http\Request;

class RedemptionController extends Controller
{
    private RedemptionService $redemptionService;

    public function __construct(RedemptionService $redemptionService)
    {
        $this->redemptionService = $redemptionService;
    }

    public function redeem(RedeemRewardRequest $request)
    {
        $user = $request->user();
        $productId = $request->input('product_id');
        $variantId = $request->input('variant_id');
        $shippingDetails = $request->input('shipping_details');
        
        // Debug logging
        \Log::info('RedemptionController.redeem', [
            'user_id' => $user->id,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'user_points_balance' => $user->points_balance
        ]);

        $order = $this->redemptionService->processRedemption($user, $productId, $shippingDetails, $variantId);

        // Return the newly created order wrapped in an OrderData object
        return OrderData::from($order);
    }
}