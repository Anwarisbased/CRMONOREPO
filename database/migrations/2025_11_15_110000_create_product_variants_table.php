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
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->string('sku')->nullable(); // for variant-specific SKU
            $table->string('size')->nullable(); // e.g., "S", "M", "L", "XL"
            $table->string('color')->nullable(); // e.g., "Black", "Sage Green"
            $table->string('material')->nullable(); // for future extensibility
            $table->integer('stock_quantity')->default(0); // inventory tracking
            $table->unsignedInteger('points_cost')->nullable(); // override parent product's points_cost if set
            $table->boolean('is_active')->default(true); // to enable/disable variants
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};