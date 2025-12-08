<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First check if the users table exists before attempting to rename it
        if (Schema::hasTable('users')) {
            // Rename the users table to tenant_users
            Schema::rename('users', 'tenant_users');
        }
    }

    public function down(): void
    {
        // Rename back to users
        if (Schema::hasTable('tenant_users')) {
            Schema::rename('tenant_users', 'users');
        }
    }
};