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
        Schema::table('reward_codes', function (Blueprint $table) {
            if (Schema::hasColumn('reward_codes', 'product_id')) {
                $table->dropForeign(['product_id']);
                $table->dropColumn('product_id');
            }
            
            $table->foreignId('commercial_good_id')->nullable()->constrained('commercial_goods')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reward_codes', function (Blueprint $table) {
            $table->dropForeign(['commercial_good_id']);
            $table->dropColumn('commercial_good_id');
            
            // Re-add product_id (assuming it was nullable and constrained to products/reward_items)
            // Note: In down migration, 'products' table might be 'reward_items' depending on migration order
            $table->foreignId('product_id')->nullable()->constrained('reward_items')->nullOnDelete(); 
        });
    }
};
