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
        Schema::create('tenant_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id'); // Foreign key to tenants table (which uses string IDs)
            $table->date('date');
            $table->integer('total_scans')->default(0);
            $table->bigInteger('total_gmv_cents')->default(0);
            $table->bigInteger('points_outstanding')->default(0);
            $table->integer('orders_pending')->default(0);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->unique(['tenant_id', 'date']); // Ensure one record per tenant per day
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_daily_stats');
    }
};
