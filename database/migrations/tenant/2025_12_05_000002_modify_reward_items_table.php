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
        Schema::table('reward_items', function (Blueprint $table) {
            // Drop columns if they exist
            if (Schema::hasColumn('reward_items', 'price')) {
                $table->dropColumn('price');
            }
            if (Schema::hasColumn('reward_items', 'is_scannable')) {
                $table->dropColumn('is_scannable');
            }
            
            // Add new columns
            $table->string('pod_sku')->nullable()->after('sku');
            $table->integer('cost_basis_cents')->nullable()->after('pod_sku');
            
            // Ensure points_cost exists (it might already be there or named differently, checking/adding)
            if (!Schema::hasColumn('reward_items', 'points_cost')) {
                $table->integer('points_cost')->default(0)->after('cost_basis_cents');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reward_items', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable(); // Assuming original type
            $table->boolean('is_scannable')->default(true); // Assuming original default
            
            $table->dropColumn(['pod_sku', 'cost_basis_cents']);
            // We don't drop points_cost as it might have been there or is critical
        });
    }
};
