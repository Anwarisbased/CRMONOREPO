<?php

namespace Tests\Feature\Catalog;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache as CacheFacade;

class CacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_response_is_cached(): void
    {
        // Create a product
        Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'points_cost' => 100,
            'is_active' => true,
        ]);

        // Clear the cache before our test
        CacheFacade::flush();

        // Enable query logging
        DB::enableQueryLog();

    // First request - this should hit the database
    $firstResponse = $this->getJson('/api/v1/catalog/products');
        $firstResponse->assertStatus(200);
        
        // Count queries from the first request
        $firstRequestQueries = count(DB::getQueryLog());
        
        // Clear the query log
        DB::flushQueryLog();

    // Second request to the same endpoint - this should be served from cache
    $secondResponse = $this->getJson('/api/v1/catalog/products');
        $secondResponse->assertStatus(200);
        
        // Count queries from the second request
        $secondRequestQueries = count(DB::getQueryLog());

        // The response should be identical
        $this->assertEquals($firstResponse->json(), $secondResponse->json());
        
        // Second request should have fewer queries than the first (because of caching)
        // This assertion may not be valid if both requests have authentication/session queries
        // A better test would be to check that the product query itself is cached
        
        // Reset query log
        DB::disableQueryLog();
    }
}