<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Product;

class CatalogFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_products_returns_products(): void
    {
        Product::factory(3)->create();

        $response = $this->getJson('/api/v1/catalog/products');

        $response->assertStatus(200);

        $this->assertCount(3, $response->json());
    }

    public function test_show_product_returns_product(): void
    {
        $product = Product::factory()->create(['name' => 'Test Product']);

        $response = $this->getJson('/api/v1/catalog/products/' . $product->id);

        $response->assertStatus(200)->assertJsonFragment([
            'id' => $product->id,
            'name' => 'Test Product'
        ]);
    }

    public function test_featured_products_endpoint_returns_featured(): void
    {
        Product::factory()->create(['is_featured' => true]);
        Product::factory()->create(['is_featured' => false]);

        $response = $this->getJson('/api/v1/catalog/featured');

        $response->assertStatus(200);

        $products = $response->json();
        $this->assertNotEmpty($products);
        foreach ($products as $p) {
            $this->assertTrue($p['is_featured'] ?? true);
        }
    }

    public function test_new_products_endpoint_returns_new(): void
    {
        Product::factory()->create(['is_new' => true]);
        Product::factory()->create(['is_new' => false]);

        $response = $this->getJson('/api/v1/catalog/new');

        $response->assertStatus(200);

        $products = $response->json();
        $this->assertNotEmpty($products);
        foreach ($products as $p) {
            $this->assertTrue($p['is_new'] ?? true);
        }
    }

    public function test_get_categories_returns_ok(): void
    {
        $response = $this->getJson('/api/v1/catalog/categories');

    $response->assertStatus(200);
    $this->assertIsArray($response->json());
    }
}
