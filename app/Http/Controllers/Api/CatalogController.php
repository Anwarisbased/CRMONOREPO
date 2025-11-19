<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Data\Catalog\ProductData;
use App\Data\Catalog\CategoryData;
use App\Services\CatalogService;
use App\Http\Requests\CatalogFilterRequest;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    /**
     * Get a paginated list of products with filtering, sorting, and eligibility
     */
    public function index(CatalogFilterRequest $request)
    {
        $products = $this->catalogService->getProducts(
            $request->validated(), 
            $request->user()
        );

        // Manually construct the paginated response structure
        return response()->json([
            'data' => ProductData::collect($products->items()),
            'links' => [
                'first' => $products->url(1),
                'last' => $products->url($products->lastPage()),
                'prev' => $products->previousPageUrl(),
                'next' => $products->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $products->currentPage(),
                'from' => $products->firstItem(),
                'last_page' => $products->lastPage(),
                'path' => $products->path(),
                'per_page' => $products->perPage(),
                'to' => $products->lastItem(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Get a single product with eligibility information
     */
    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $product = $this->catalogService->getProductWithEligibility($id, $user);
        
        if (!$product) {
            return response()->json([
                'message' => 'Product not found'
            ], 404);
        }

        // If the user is authenticated, attach eligibility data
        if ($user) {
            $product->eligibility = app(\App\Services\ProductEligibilityService::class)
                ->checkEligibility($user, $product);
            
            // For authenticated users, return full product data with eligibility
            return response()->json(ProductData::from($product));
        } else {
            // For unauthenticated users, return product data without eligibility
            // Create the ProductData object manually to exclude eligibility
            $productData = new ProductData(
                id: $product->id,
                name: $product->name,
                sku: $product->sku,
                description: $product->description,
                shortDescription: $product->short_description,
                pointsAward: $product->points_award,
                pointsCost: $product->points_cost,
                requiredRankKey: $product->required_rank_key,
                isActive: $product->is_active,
                isFeatured: $product->is_featured,
                isNew: $product->is_new,
                categoryId: $product->category_id,
                category: $product->category ? CategoryData::fromModel($product->category) : null,
                brand: $product->brand,
                strainType: $product->strain_type,
                thcContent: $product->thc_content,
                cbdContent: $product->cbd_content,
                productForm: $product->product_form,
                marketingSnippet: $product->marketing_snippet,
                imageUrls: $product->image_urls,
                tags: $product->tags,
                sortOrder: $product->sort_order,
                availableFrom: $product->available_from,
                availableUntil: $product->available_until,
                createdAt: $product->created_at,
                updatedAt: $product->updated_at,
                metaData: $product->meta_data ?? [],
                // eligibility is intentionally omitted for unauthenticated users
            );
            
            // Convert to array and remove eligibility key if it exists
            $responseData = $productData->toArray();
            unset($responseData['eligibility']);
            
            return response()->json($responseData);
        }
    }

    // Backward compatibility methods
    public function getProducts(Request $request)
    {
        $user = $request->user();
        $productModels = $this->catalogService->getAllRewardProducts($user);
        
        // Convert Eloquent models to Laravel Data objects
        $productsData = $productModels->map(function ($productModel) {
            return \App\Data\Catalog\ProductData::fromModel($productModel);
        });
        
        return response()->json([
            'products' => $productsData
        ]);
    }

    public function getProduct(Request $request, int $id)
    {
        $user = $request->user();
        $productModel = $this->catalogService->getProductWithEligibility($id, $user);
        
        if (!$productModel) {
            return response()->json([
                'message' => 'Product not found'
            ], 404);
        }
        
        // Convert the Eloquent model to a Laravel Data object
        $productData = \App\Data\Catalog\ProductData::fromModel($productModel);
        
        return response()->json($productData);
    }
    

    
    public function getCategories()
    {
        $categoryModels = $this->catalogService->getCategories();
        
        $categoriesData = $categoryModels->map(function ($categoryModel) {
            return \App\Data\Catalog\CategoryData::fromModel($categoryModel);
        });
        
        return response()->json([
            'categories' => $categoriesData
        ]);
    }
    
    public function getFeaturedProducts(Request $request)
    {
        $user = $request->user();
        $productModels = $this->catalogService->getFeaturedProducts($user);
        
        // Convert Eloquent models to Laravel Data objects
        $productsData = $productModels->map(function ($productModel) {
            return \App\Data\Catalog\ProductData::fromModel($productModel);
        });
        
        return response()->json([
            'products' => $productsData
        ]);
    }
    
    public function getNewProducts(Request $request)
    {
        $user = $request->user();
        $productModels = $this->catalogService->getNewProducts($user);
        
        // Convert Eloquent models to Laravel Data objects
        $productsData = $productModels->map(function ($productModel) {
            return \App\Data\Catalog\ProductData::fromModel($productModel);
        });
        
        return response()->json([
            'products' => $productsData
        ]);
    }
}
