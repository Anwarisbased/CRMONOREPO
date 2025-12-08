<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        // Add the has_received_welcome_gift column to tenant_users table if it doesn't exist
        if (Schema::hasTable('tenant_users')) {
            $columns = Schema::getColumnListing('tenant_users');
            if (!in_array('has_received_welcome_gift', $columns)) {
                Schema::table('tenant_users', function (Blueprint $table) {
                    $table->boolean('has_received_welcome_gift')->default(false)->after('referred_by_user_id');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenant_users')) {
            Schema::table('tenant_users', function (Blueprint $table) {
                $table->dropColumn('has_received_welcome_gift');
            });
        }
    }
};