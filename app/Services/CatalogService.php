<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\ProductCategory;
use App\Models\ActionLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use App\Settings\GeneralSettings;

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
        $cacheKey = $this->getProductsCacheKey($filters, $user);
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($filters, $user) {
            $query = Product::query()
                ->active()
                ->rewardable()
                ->with(['category', 'variants']);

            // Apply filters
            if (isset($filters['category_id']) && $filters['category_id']) {
                $query->where('category_id', $filters['category_id']);
            }

            if (isset($filters['category_slug']) && $filters['category_slug']) {
                $query->whereHas('category', function($q) use ($filters) {
                    $q->where('slug', $filters['category_slug']);
                });
            }

            if (isset($filters['is_featured']) && $filters['is_featured']) {
                $query->featured();
            }

            if (isset($filters['is_new']) && $filters['is_new']) {
                $query->new();
            }

            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'sort_order';
            $sortDirection = $filters['sort_direction'] ?? 'asc';
            
            // Validate sort field to prevent injection
            $allowedSortFields = [
                'created_at', 'updated_at', 'sort_order', 'name', 'points_cost', 'points_award'
            ];
            
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortDirection);
            } else {
                $query->orderBy('sort_order', 'asc');
            }

            // Apply pagination
            $limit = min($filters['limit'] ?? 15, 100); // Max 100 items per page
            $products = $query->paginate($limit);

            // Apply eligibility if user is authenticated
            if ($user) {
                $products->getCollection()->transform(function ($product) use ($user) {
                    $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);
                    return $product;
                });
            }

            return $products;
        });
    }

    private function getProductsCacheKey(array $filters, ?User $user = null): string
    {
        $userPart = $user ? "user_{$user->id}" : 'no_user';
        $filterPart = http_build_query($filters);
        
        return "catalog_products_filtered_{$userPart}_{$filterPart}";
    }

    public function getAllRewardProducts(?User $user = null): Collection
    {
        $cacheKey = $user ? "catalog_products_user_{$user->id}" : 'catalog_products_all';
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($user) {
            $products = Product::active()
                ->rewardable()
                ->with(['category', 'variants'])
                ->orderBy('sort_order')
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
    
    public function getProductWithEligibility(int $productId, ?User $user = null): ?Product
    {
        $cacheKey = $user ? 
            "product_{$productId}_user_{$user->id}" : 
            "product_{$productId}_no_user";
            
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($productId, $user) {
            $product = Product::active()
                ->with(['category', 'variants'])
                ->find($productId);
                
            if (!$product) {
                return null;
            }
            
            if ($user) {
                $product->eligibility = $this->productEligibilityService->checkEligibility($user, $product);
            }
            
            return $product;
        });
    }
    
    public function getFeaturedProducts(?User $user = null, int $limit = 12): Collection
    {
        $cacheKey = $user ? 
            "featured_products_user_{$user->id}_limit_{$limit}" : 
            "featured_products_no_user_limit_{$limit}";
            
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($user, $limit) {
            $products = Product::active()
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
            $products = Product::active()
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