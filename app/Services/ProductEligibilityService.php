<?php

namespace App\Services;

use App\Domain\MetaKeys;
use App\Models\Product;
use App\Models\User;
use App\Models\ActionLog;
use Illuminate\Support\Facades\Config;

class ProductEligibilityService
{
    protected $economyService;
    protected $rankService;

    public function __construct(
        EconomyService $economyService,
        RankService $rankService
    ) {
        $this->economyService = $economyService;
        $this->rankService = $rankService;
    }

    public function checkEligibility(User $user, Product $product): array
    {
        $eligibility = [
            'is_eligible' => true,
            'reasons' => [],
            'eligible_for_free_claim' => false,
        ];

        // Check if user can afford the product
        if (!$this->canAfford($user, $product)) {
            $eligibility['is_eligible'] = false;
            $eligibility['reasons'][] = 'insufficient_points';
        }

        // Check rank requirements
        if (!$this->meetsRankRequirement($user, $product)) {
            $eligibility['is_eligible'] = false;
            $eligibility['reasons'][] = 'rank_requirement_not_met';
        }

        // Check if eligible for free claim (welcome gift or referral gift)
        $eligibility['eligible_for_free_claim'] = $this->isEligibleForFreeClaim($user, $product);

        return $eligibility;
    }

    protected function canAfford(User $user, Product $product): bool
    {
        // Get the authoritative points balance from the user model and meta
        $userMeta = $user->meta ?: [];
        $userPoints = (int) ($userMeta[MetaKeys::POINTS_BALANCE] ?? $user->points_balance ?? 0);
        
        // Debug logging to see what values are being compared
        \Log::info('ProductEligibilityService.canAfford', [
            'user_id' => $user->id,
            'user_points_balance' => $userPoints,
            'product_points_cost' => $product->points_cost,
            'can_afford' => $userPoints >= $product->points_cost
        ]);
        
        // Check using the authoritative source
        return $userPoints >= $product->points_cost;
    }

    protected function meetsRankRequirement(User $user, Product $product): bool
    {
        if (empty($product->required_rank_key)) {
            return true;
        }

        // Use the method that works with User model
        $userRank = $this->rankService->determineRankForUser($user);
        $requiredRank = $this->rankService->getRankByKey($product->required_rank_key);

        if (!$requiredRank) {
            return true; // Invalid rank requirement
        }

        // If we have both ranks, compare their points required
        if ($userRank && $requiredRank) {
            // Compare the points required for the ranks
            // A user 'meets' a rank requirement if their current rank has 
            // at least as many points required as the required rank
            $userRankPointsRequired = $userRank->points_required ?? 0;
            return $userRankPointsRequired >= $requiredRank->pointsRequired->toInt();
        }
        
        return false;
    }

    protected function isEligibleForFreeClaim(User $user, Product $product): bool
    {
        // Check if this is a welcome gift or referral gift
        $welcomeGiftId = Config::get('cannarewards.welcome_gift_product_id');
        $referralGiftId = Config::get('cannarewards.referral_sign_up_gift_id');

        if ($product->id !== $welcomeGiftId && $product->id !== $referralGiftId) {
            return false;
        }

        // Check if user has scanned 0 or 1 products (eligible for free claim)
        $scanCount = ActionLog::where('user_id', $user->id)
            ->where('action_type', 'scan')
            ->count();
        return $scanCount <= 1;
    }
}