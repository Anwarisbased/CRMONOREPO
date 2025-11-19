<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Event;
use App\Events\WishlistUpdated;

class WishlistFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_wishlist_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'in_wishlist' => true,
                'message' => 'Saved to wishlist'
            ]);

        // Verify the wishlist record was created
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => null
        ]);

        // Toggle again to remove
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'in_wishlist' => false,
                'message' => 'Removed from wishlist'
            ]);

        // Verify the wishlist record was deleted
        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id
        ]);
    }

    public function test_user_can_toggle_wishlist_item_with_variant(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id,
                'variant_id' => $variant->id
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'in_wishlist' => true,
                'message' => 'Saved to wishlist'
            ]);

        // Verify the wishlist record was created with variant
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id
        ]);
    }

    public function test_user_can_get_their_wishlist(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Test Product']);
        $wishlistItem = Wishlist::create([
            'user_id' => $user->id,
            'product_id' => $product->id
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/wishlist');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'product_name' => 'Test Product'
            ]);
    }

    public function test_user_can_check_wishlist_status(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        
        // Check before adding
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/wishlist/check/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'in_wishlist' => false
            ]);

        // Add to wishlist
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id
            ]);

        // Check after adding
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/wishlist/check/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'in_wishlist' => true
            ]);
    }

    public function test_wishlist_toggle_fires_event(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id
            ]);

        Event::assertDispatched(function (WishlistUpdated $event) use ($user, $product) {
            return $event->user->id === $user->id
                && $event->product->id === $product->id
                && $event->action === 'added';
        });

        // Remove from wishlist
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', [
                'product_id' => $product->id
            ]);

        Event::assertDispatched(function (WishlistUpdated $event) use ($user, $product) {
            return $event->user->id === $user->id
                && $event->product->id === $product->id
                && $event->action === 'removed';
        });
    }

    public function test_validation_errors_for_toggle(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }
}