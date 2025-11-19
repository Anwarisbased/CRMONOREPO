<?php

namespace App\Services;

use App\Domain\MetaKeys;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Jobs\SendOrderConfirmation;
use App\Domain\ValueObjects\UserId;
use App\Domain\ValueObjects\Points;
use App\Events\RewardRedeemed;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class RedemptionService
{
    protected $economyService;
    protected $productEligibilityService;
    protected $orderService;
    protected $actionLogService;
    
    public function __construct(
        EconomyService $economyService,
        \App\Services\ProductEligibilityService $productEligibilityService,
        OrderService $orderService,
        ActionLogService $actionLogService
    ) {
        $this->economyService = $economyService;
        $this->productEligibilityService = $productEligibilityService;
        $this->orderService = $orderService;
        $this->actionLogService = $actionLogService;
    }
    
    /**
     * Process a product redemption for a user.
     *
     * @param \App\Models\User $user The user making the redemption
     * @param int $productId The ID of the product being redeemed
     * @param array|null $shippingDetails Shipping details for the order. If null, will use user's default.
     * @return \App\Models\Order The created order
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the product is not found
     * @throws \Exception If user is not eligible for redemption
     */
    public function processRedemption(User $user, int $productId, ?array $shippingDetails): Order
    {
        // If shippingDetails are not provided, use the user's default shipping address.
        if ($shippingDetails === null) {
            $shippingDetails = [
                'first_name' => $user->shipping_first_name,
                'last_name' => $user->shipping_last_name,
                'address_1' => $user->shipping_address_1,
                'address_2' => $user->shipping_address_2,
                'city' => $user->shipping_city,
                'state' => $user->shipping_state,
                'postcode' => $user->shipping_postcode,
                'country' => $user->shipping_country ?? 'US',
                'phone' => $user->phone_number,
            ];
        }
        
        // Wrap the entire redemption process in a database transaction for atomicity
        return DB::transaction(function () use ($user, $productId, $shippingDetails) {
            $product = Product::findOrFail($productId);
            
            // Check user eligibility using the ProductEligibilityService
            $eligibility = $this->productEligibilityService->checkEligibility($user, $product);
            if (!$eligibility['is_eligible']) {
                $reason = $eligibility['reasons'][0] ?? 'not_eligible';
                if ($reason === 'insufficient_points') {
                    throw new \Exception('Insufficient points for redemption.', 402);
                } else if ($reason === 'rank_requirement_not_met') {
                    $productRank = $product->required_rank_key;
                    throw new \Exception("You must be rank '{$productRank}' or higher to redeem this item.", 403);
                } else {
                    throw new \Exception('User is not eligible for redemption', 400);
                }
            }
            
            // Create order using the new method in OrderService
            $order = $this->orderService->createOrderFromRedemption($user, $product, $shippingDetails);
            
            // Deduct points from user if there's a cost
            if ($product->points_cost > 0) {
                 $this->economyService->deductPoints($user, $product->points_cost, "Redeemed: {$product->name}");
            }
            
            // Record the action log entry with detailed information
            $logMetaData = [
                'description' => 'Redeemed: ' . $product->name,
                'points_change' => -$product->points_cost,
                'new_balance' => $user->fresh()->points_balance,
                'order_id' => $order->id
            ];
            
            $this->actionLogService->record(
                \App\Domain\ValueObjects\UserId::fromInt($user->id),
                'redeem',
                $product->id,
                $logMetaData
            );
            
            // Fire the RewardRedeemed event with the user and order
            event(new RewardRedeemed($user, $order));
            
            return $order;
        });
    }
    
    /**
     * Validates the shipping details provided for an order.
     *
     * @param array $shippingDetails The shipping details to validate
     * @return void
     * @throws \Exception If any required shipping field is missing or invalid
     */
    protected function validateShippingDetails(array $shippingDetails): void
    {
        $requiredFields = ['first_name', 'last_name', 'address_1', 'city', 'state', 'postcode'];
        
        foreach ($requiredFields as $field) {
            if (empty($shippingDetails[$field])) {
                throw new \Exception("Shipping {$field} is required.");
            }
        }
        
        // Validate postcode format (simple US format)
        if (!preg_match('/^\d{5}(-\d{4})?$/', $shippingDetails['postcode'])) {
            throw new \Exception("Invalid postcode format.");
        }
        
        // Validate state format (2-letter US state)
        if (!preg_match('/^[A-Z]{2}$/', $shippingDetails['state'])) {
            throw new \Exception("Invalid state format.");
        }
    }
}
