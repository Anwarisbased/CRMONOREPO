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
        // Add required columns as per vertical slice specification if they don't exist
        if (!Schema::hasColumn('users', 'first_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('first_name')->after('id');
            });
        }
        
        if (!Schema::hasColumn('users', 'last_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('last_name')->after('first_name')->nullable();
            });
        }
        
        if (!Schema::hasColumn('users', 'phone_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone_number', 20)->after('email_verified_at')->nullable()->index();
            });
        }
        
        if (!Schema::hasColumn('users', 'date_of_birth')) {
            Schema::table('users', function (Blueprint $table) {
                $table->date('date_of_birth')->after('phone_number')->nullable();
            });
        }
        
        if (!Schema::hasColumn('users', 'points_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('points_balance')->default(0)->after('date_of_birth')->index();
            });
        }
        
        if (!Schema::hasColumn('users', 'current_rank_key')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('current_rank_key', 50)->after('lifetime_points')->nullable()->index();
            });
        }
        
        if (!Schema::hasColumn('users', 'referral_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('referral_code', 50)->after('current_rank_key')->nullable()->index();
            });
        }
        
        if (!Schema::hasColumn('users', 'referred_by_user_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('referred_by_user_id')->after('referral_code')->nullable();
            });
        }
        
        // Add shipping address fields
        if (!Schema::hasColumn('users', 'shipping_first_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_first_name', 100)->after('referred_by_user_id')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_last_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_last_name', 100)->after('shipping_first_name')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_address_1')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_address_1', 255)->after('shipping_last_name')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_address_2')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_address_2', 255)->after('shipping_address_1')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_city', 100)->after('shipping_address_2')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_state')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_state', 100)->after('shipping_city')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_postcode')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_postcode', 20)->after('shipping_state')->nullable();
            });
        }
        if (!Schema::hasColumn('users', 'shipping_country')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('shipping_country', 100)->after('shipping_postcode')->nullable();
            });
        }
        
        // Make email field unique if not already unique
        if (!Schema::hasIndex('users', 'users_email_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email');
            });
        }
        
        // Add email index if it doesn't exist
        if (!Schema::hasIndex('users', 'users_email_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('email');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes if they exist before dropping columns
        if (Schema::hasIndex('users', 'users_email_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['email']);
            });
        }
        
        if (Schema::hasIndex('users', 'users_email_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['email']);
            });
        }
        
        if (Schema::hasIndex('users', 'users_current_rank_key_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['current_rank_key']);
            });
        }
        
        if (Schema::hasIndex('users', 'users_points_balance_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['points_balance']);
            });
        }
        
        if (Schema::hasIndex('users', 'users_referral_code_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['referral_code']);
            });
        }
        
        if (Schema::hasIndex('users', 'users_phone_number_index')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['phone_number']);
            });
        }
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'phone_number',
                'date_of_birth',
                'points_balance',
                'current_rank_key',
                'referral_code',
                'referred_by_user_id',
                'shipping_first_name',
                'shipping_last_name',
                'shipping_address_1',
                'shipping_address_2',
                'shipping_city',
                'shipping_state',
                'shipping_postcode',
                'shipping_country',
            ]);
        });
    }
};