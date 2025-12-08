<?php

namespace App\Services;

use App\Enums\ActionType;
// use App\Models\Product;
use App\Events\RewardRedeemed;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Redemption Service
 * Refactored: Primitives only, no Value Objects.
 */
class RedemptionService
{
    protected $economyService;

    protected $productEligibilityService;

    protected $orderService;

    protected $actionLogService;

    protected $mailer;

    public function __construct(
        EconomyService $economyService,
        \App\Services\ProductEligibilityService $productEligibilityService,
        OrderService $orderService,
        ActionLogService $actionLogService,
        \Illuminate\Contracts\Mail\Mailer $mailer
    ) {
        $this->economyService = $economyService;
        $this->productEligibilityService = $productEligibilityService;
        $this->orderService = $orderService;
        $this->actionLogService = $actionLogService;
        $this->mailer = $mailer;
    }

    /**
     * Process a product redemption for a user.
     *
     * @param  \App\Models\User  $user  The user making the redemption
     * @param  int  $productId  The ID of the product being redeemed
     * @param  array|null  $shippingDetails  Shipping details for the order. If null, will use user's default.
     * @param  int|null  $variantId  The ID of the product variant being redeemed (if applicable)
     * @return \App\Models\Order The created order
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the product is not found
     * @throws \Exception If user is not eligible for redemption
     */
    public function processRedemption(User $user, int $rewardItemId, ?array $shippingDetails, ?int $variantId = null, bool $skipEligibility = false): Order
    {
        // Validation: Shipping Details
        if ($shippingDetails === null) {
            $defaultAddress = $user->defaultAddress;
            if (! $defaultAddress) {
                throw new \Exception('No default shipping address found. Please provide shipping details.', 422);
            }
            // ... (Existing mapping logic stays the same) ...
            $shippingDetails = [
                'first_name' => $defaultAddress->first_name,
                'last_name' => $defaultAddress->last_name,
                'address_1' => $defaultAddress->address_1,
                'address_2' => $defaultAddress->address_2,
                'city' => $defaultAddress->city,
                'state' => $defaultAddress->state,
                'postcode' => $defaultAddress->postal_code,
                'country' => $defaultAddress->country ?? 'US',
                'phone' => $defaultAddress->phone ?? $user->phone_number,
            ];
        }

        // TRANSACTION START
        return DB::transaction(function () use ($user, $rewardItemId, $shippingDetails, $variantId, $skipEligibility) {

            // 1. LOCK USER (Prevent spending points they don't have)
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            // 2. LOCK REWARD ITEM (Prevent data shifting mid-transaction)
            $rewardItem = \App\Models\RewardItem::where('id', $rewardItemId)->lockForUpdate()->firstOrFail();

            // 3. CHECK ELIGIBILITY
            if (! $skipEligibility) {
                $eligibility = $this->productEligibilityService->checkEligibility($user, $rewardItem);
                if (! $eligibility['is_eligible']) {
                    $reason = $eligibility['reasons'][0] ?? 'not_eligible';
                    if ($reason === 'insufficient_points') {
                        throw new \Exception('Insufficient points for redemption.', 402);
                    } elseif ($reason === 'rank_requirement_not_met') {
                        throw new \Exception('Rank requirement not met.', 403);
                    } else {
                        throw new \Exception('User is not eligible for redemption', 400);
                    }
                }
            }

            // 4. HANDLE STOCK & VARIANTS (CRITICAL FIX)
            $variant = null;

            // Check if reward item HAS variants in the DB (Robust check)
            if ($rewardItem->variants()->exists()) {
                if (! $variantId) {
                    throw new \Exception('This reward item requires a variant selection (Size/Color).', 422);
                }

                // LOCK THE SPECIFIC VARIANT ROW
                $variant = \App\Models\ProductVariant::where('id', $variantId)
                    ->where('product_id', $rewardItemId) // Security: Ensure variant belongs to reward item (using product_id column)
                    ->lockForUpdate()
                    ->first();

                if (! $variant) {
                    throw new \Exception('Invalid variant selected.', 422);
                }

                // POD MODE: Ensure variant exists but ignore stock quantity
                if (! $variant) {
                    throw new \Exception('Invalid variant selected.', 422);
                }
                // No stock decrement needed for POD
            } else {
                // POD MODE: Simple reward item stock check ignored. No action needed.
            }

            // 5. CREATE ORDER
            $order = $this->orderService->createOrderFromRedemption($user, $rewardItem, $shippingDetails, $variant);

            // 6. DEDUCT POINTS
            if ($rewardItem->points_cost > 0) {
                // Note: The economy service also locks the user, but since we are in a transaction
                // and already locked the user above, this is safe.
                $this->economyService->deductPoints($user, $rewardItem->points_cost, "Redeemed: {$rewardItem->name}");
            }

            // 7. LOGGING
            $logMetaData = [
                'description' => 'Redeemed: '.$rewardItem->name,
                'points_change' => -$rewardItem->points_cost,
                'new_balance' => $user->fresh()->points_balance,
                'order_id' => $order->id,
                'variant_id' => $variantId,
            ];

            $this->actionLogService->record(
                $user->id,
                ActionType::REDEEM->value,
                $rewardItem->id,
                $logMetaData
            );

            event(new RewardRedeemed($user, $order));

            \App\Jobs\ProcessRedemption::dispatch($order)->afterCommit();

            // --- NEW: Send confirmation directly ---
            try {
                $user->notify(new \App\Notifications\OrderConfirmationNotification($order));
                \Log::info('Order confirmation sent synchronously.', ['order_id' => $order->id]);
            } catch (\Exception $e) {
                // Log the failure but don't crash the user's request.
                // The user's redemption was successful, only the email failed.
                \Log::error('Failed to send order confirmation email synchronously.', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
            // --- END NEW ---

            return $order;
        });
    }

    /**
     * Validates the shipping details provided for an order.
     *
     * @param  array  $shippingDetails  The shipping details to validate
     *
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
        if (! preg_match('/^\d{5}(-\d{4})?$/', $shippingDetails['postcode'])) {
            throw new \Exception('Invalid postcode format.');
        }

        // Validate state format (2-letter US state)
        if (! preg_match('/^[A-Z]{2}$/', $shippingDetails['state'])) {
            throw new \Exception('Invalid state format.');
        }
    }
}
