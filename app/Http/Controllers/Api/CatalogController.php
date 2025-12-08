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

    public function index(CatalogFilterRequest $request)
    {
        $products = $this->catalogService->getProducts(
            $request->validated(), 
            $request->user()
        );

        // Spatie Laravel Data automatically handles LengthAwarePaginator
        // Result: { data: [...], links: {...}, meta: {...} }
        return ProductData::collect($products);
    }

    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $product = $this->catalogService->getProductWithEligibility($id, $user);
        
        if (!$product) {
            abort(404, 'Product not found');
        }

        // If user is authenticated, eligibility is already attached by the service
        // If not, we return the product data (eligibility will be null/default based on Data object definition)
        return ProductData::from($product);
    }
    
    public function getFeaturedProducts(Request $request)
    {
        $user = $request->user();
        $products = $this->catalogService->getFeaturedProducts($user);
        return ProductData::collect($products);
    }
    
    public function getNewProducts(Request $request)
    {
        $user = $request->user();
        $products = $this->catalogService->getNewProducts($user);
        return ProductData::collect($products);
    }
    
    public function getCategories()
    {
        $categories = $this->catalogService->getCategories();
        return CategoryData::collect($categories);
    }

    // Legacy Aliases
    public function getProducts(Request $request) { return $this->index(new CatalogFilterRequest($request->all())); }
    public function getProduct(Request $request, int $id) { return $this->show($request, $id); }
}
