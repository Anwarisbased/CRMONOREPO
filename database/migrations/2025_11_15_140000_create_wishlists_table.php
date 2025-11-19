<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Nullable: User might wishlist the "Concept" of the product, or a specific Size/Color
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            
            $table->timestamps();

            // Prevent duplicate entries for the same configuration
            $table->unique(['user_id', 'product_id', 'product_variant_id'], 'wishlist_unique_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};