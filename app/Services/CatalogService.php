<?php

namespace App\Services;

use App\Models\ActionLog;
use App\Models\ProductCategory;
use App\Models\RewardItem;
use App\Models\User;
use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogService
{
    protected $productEligibilityService;

    protected $cacheTtl;

    private GeneralSettings $settings;

    public function __construct(
        ProductEligibilityService $productEligibilityService,
        GeneralSettings $settings
    ) {
        $this->productEligibilityService = $productEligibilityService;
        $this->settings = $settings;
        $this->cacheTtl = config('cache.catalog_ttl', 1800); // 30 minutes
    }

    public function getProducts(array $filters, ?User $user = null)
    {
        // Default to 'reward' if no type specified, or handle based on request
        $type = $filters['type'] ?? 'reward';

        $cacheKey = $this->getProductsCacheKey($filters, null);

        $products = Cache::remember($cacheKey, $this->cacheTtl, function () use ($filters, $type) {

            if ($type === 'good') {
                $query = \App\Models\CommercialGood::query()
                    ->where('is_active', true);
            } else {
                // Default to RewardItem
                $query = \App\Models\RewardItem::query()
                    ->active()
                    ->rewardable() // ensure it costs points
                    ->with(['category', 'variants']);
            }

            // Apply filters common to both or specific
            if (isset($filters['category_id']) && $filters['category_id']) {
                $query->where('category_id', $filters['category_id']);
            }

            // Note: CommercialGood might not have 'category' relationship set up yet based on file view
            // keeping it safe with existence checks if needed, but assuming standard filters apply roughly

            if ($type === 'reward') {
                if (isset($filters['category_slug']) && $filters['category_slug']) {
                    $query->whereHas('category', function ($q) use ($filters) {
                        $q->where('slug', $filters['category_slug']);
                    });
                }

                if (isset($filters['is_featured']) && $filters['is_featured']) {
                    $query->featured();
                }

                if (isset($filters['is_new']) && $filters['is_new']) {
                    $query->new();
                }
            }

            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'sort_order';
            $sortDirection = $filters['sort_direction'] ?? 'asc';

            // Validate sort field to prevent injection
            $allowedSortFields = [
                'created_at', 'updated_at', 'sort_order', 'name', 'points_cost', 'points_awarded', 'msrp_cents',
            ];

            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortDirection);
            } else {
                if ($type === 'good') {
                    $query->orderBy('name', 'asc');
                } else {
                    $query->orderBy('sort_order', 'asc');
                }
            }

            // Apply pagination
            $limit = min($filters['limit'] ?? 15, 100);

            return $query->paginate($limit);
        });

        // Apply eligibility LIVE (only for Rewards)
        if ($user && $type === 'reward') {
            $products->getCollection()->transform(function ($product) use ($user) {
                // Clone to avoid modifying cached instance
                $product = clone $product;
                $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);

                return $product;
            });
        }

        return $products;
    }

    private function getProductsCacheKey(array $filters, ?User $user = null): string
    {
        $userPart = $user ? "user_{$user->id}" : 'no_user';
        $filterPart = http_build_query($filters);
        $type = $filters['type'] ?? 'reward';

        return "catalog_{$type}_{$userPart}_{$filterPart}";
    }

    public function getAllRewardProducts(?User $user = null): Collection
    {
        // Cache only raw products (no user-specific eligibility)
        $cacheKey = 'catalog_rewards_all';

        $products = Cache::remember($cacheKey, $this->cacheTtl, function () {
            return \App\Models\RewardItem::active()
                ->rewardable()
                ->with(['category', 'variants'])
                ->orderBy('sort_order')
                ->get();
        });

        // Apply eligibility LIVE (not cached)
        if ($user) {
            $products = $products->map(function ($product) use ($user) {
                $product = clone $product;
                $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);

                return $product;
            });
        }

        return $products;
    }

    public function getProductWithEligibility(int $productId, ?User $user = null): ?\App\Models\RewardItem
    {
        // Cache only the product (no user-specific eligibility)
        $cacheKey = "reward_item_{$productId}";

        $product = Cache::remember($cacheKey, $this->cacheTtl, function () use ($productId) {
            return \App\Models\RewardItem::active()
                ->with(['category', 'variants'])
                ->find($productId);
        });

        if (! $product) {
            return null;
        }

        // Apply eligibility LIVE (not cached)
        if ($user) {
            $product = clone $product;
            $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);
        }

        return $product;
    }

    public function getFeaturedProducts(?User $user = null, int $limit = 12): Collection
    {
        $cacheKey = $user ?
            "featured_products_user_{$user->id}_limit_{$limit}" :
            "featured_products_no_user_limit_{$limit}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($user, $limit) {
            $products = RewardItem::active()
                ->rewardable()
                ->featured()
                ->with(['category', 'variants'])
                ->limit($limit)
                ->get();

            if ($user) {
                $products = $products->map(function ($product) use ($user) {
                    $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);

                    return $product;
                });
            }

            return $products;
        });
    }

    public function getNewProducts(?User $user = null, int $limit = 12): Collection
    {
        $cacheKey = $user ?
            "new_products_user_{$user->id}_limit_{$limit}" :
            "new_products_no_user_limit_{$limit}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($user, $limit) {
            $products = RewardItem::active()
                ->rewardable()
                ->new()
                ->with(['category', 'variants'])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            if ($user) {
                $products = $products->map(function ($product) use ($user) {
                    $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);

                    return $product;
                });
            }

            return $products;
        });
    }

    public function getCategories(): Collection
    {
        return Cache::remember('product_categories', 3600, function () {
            return ProductCategory::active()
                ->root()
                ->with('children')
                ->orderBy('sort_order')
                ->get();
        });
    }

    public function clearCache(): void
    {
        // Clear all catalog-related cache
        Cache::forget('catalog_products_all');
        Cache::forget('product_categories');
        // Note: User-specific caches would need to be cleared individually
        // or use cache tags for easier management
    }

    public function is_user_eligible_for_free_claim(int $product_id, int $user_id): bool
    {
        if ($user_id <= 0) {
            return false;
        }

        $welcome_reward_id = $this->settings->welcomeRewardProductId;
        $referral_gift_id = $this->settings->referralSignupGiftId;

        if ($product_id === $welcome_reward_id || $product_id === $referral_gift_id) {
            $scan_count = ActionLog::where('user_id', $user_id)
                ->where('action_type', 'scan')
                ->count();

            return $scan_count <= 1;
        }

        return false;
    }
}
