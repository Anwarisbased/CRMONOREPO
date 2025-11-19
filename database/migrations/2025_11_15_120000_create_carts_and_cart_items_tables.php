<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // nullable to support guest carts
            $table->string('session_id')->nullable()->index(); // for guest cart identification
            $table->timestamp('expires_at')->nullable(); // for cart expiration logic
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_variant_id')->nullable()->constrained()->onDelete('set null'); // nullable foreign key to product_variants
            $table->integer('quantity')->default(1);
            $table->integer('points_per_unit'); // snapshot of points cost at time of adding to cart
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items'); // Drop cart_items first due to foreign key dependency
        Schema::dropIfExists('carts');
    }
};