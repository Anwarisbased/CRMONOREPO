<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create user_addresses table
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('label')->nullable(); // e.g., "Home", "Office"
            $table->string('first_name'); // required
            $table->string('last_name'); // required
            $table->string('address_1'); // required
            $table->string('address_2')->nullable(); // optional
            $table->string('city'); // required
            $table->string('state'); // required
            $table->string('postal_code'); // required
            $table->string('country')->default('US');
            $table->string('phone')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            
            // Add composite index on user_id and is_default for query optimization
            $table->index(['user_id', 'is_default']);
        });

        // Migrate existing data from users table to user_addresses table using chunking
        DB::table('users')
            ->select('id', 'first_name', 'last_name', 'shipping_first_name', 'shipping_last_name',
                     'shipping_address_1', 'shipping_address_2', 'shipping_city',
                     'shipping_state', 'shipping_postcode', 'shipping_country', 'phone_number')
            ->whereNotNull('shipping_address_1')
            ->orderBy('id')
            ->chunkById(100, function ($users) {
                foreach ($users as $user) {
                    DB::table('user_addresses')->insert([
                        'user_id' => $user->id,
                        'label' => 'Default Address',
                        'first_name' => $user->shipping_first_name ?? $user->first_name ?? 'Valued',
                        'last_name' => $user->shipping_last_name ?? $user->last_name ?? 'Customer',
                        'address_1' => $user->shipping_address_1,
                        'address_2' => $user->shipping_address_2,
                        'city' => $user->shipping_city,
                        'state' => $user->shipping_state,
                        'postal_code' => $user->shipping_postcode,
                        'country' => $user->shipping_country ?? 'US',
                        'phone' => $user->phone_number, // using phone_number as fallback since shipping_phone doesn't exist
                        'is_default' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        // Remove shipping fields from users table
        Schema::table('users', function (Blueprint $table) {
            // Check if columns exist before dropping them (for safety)
            if (Schema::hasColumn('users', 'shipping_first_name')) {
                $table->dropColumn('shipping_first_name');
            }
            if (Schema::hasColumn('users', 'shipping_last_name')) {
                $table->dropColumn('shipping_last_name');
            }
            if (Schema::hasColumn('users', 'shipping_address_1')) {
                $table->dropColumn('shipping_address_1');
            }
            if (Schema::hasColumn('users', 'shipping_address_2')) {
                $table->dropColumn('shipping_address_2');
            }
            if (Schema::hasColumn('users', 'shipping_city')) {
                $table->dropColumn('shipping_city');
            }
            if (Schema::hasColumn('users', 'shipping_state')) {
                $table->dropColumn('shipping_state');
            }
            if (Schema::hasColumn('users', 'shipping_postcode')) {
                $table->dropColumn('shipping_postcode');
            }
            if (Schema::hasColumn('users', 'shipping_country')) {
                $table->dropColumn('shipping_country');
            }
            // Only drop shipping_phone if it exists (since it doesn't appear to be in the schema)
            if (Schema::hasColumn('users', 'shipping_phone')) {
                $table->dropColumn('shipping_phone');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add back shipping columns to users table
        Schema::table('users', function (Blueprint $table) {
            $table->string('shipping_first_name')->nullable();
            $table->string('shipping_last_name')->nullable();
            $table->string('shipping_address_1')->nullable();
            $table->string('shipping_address_2')->nullable();
            $table->string('shipping_city')->nullable();
            $table->string('shipping_state')->nullable();
            $table->string('shipping_postcode')->nullable();
            $table->string('shipping_country', 100)->nullable();
        });

        // Drop the user_addresses table
        Schema::dropIfExists('user_addresses');
    }
};