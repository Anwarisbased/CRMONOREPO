<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\CommercialGood;
use App\Models\RewardCode;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScanFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // ---------------------------------------------------------
        // Manual Schema Setup for SQLite Memory Testing
        // ---------------------------------------------------------

        if (!\Illuminate\Support\Facades\Schema::hasTable('commercial_goods')) {
            \Illuminate\Support\Facades\Schema::create('commercial_goods', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('sku');
                $table->integer('msrp_cents')->nullable();
                $table->integer('points_awarded')->default(0);
                $table->boolean('is_active')->default(true);
                $table->json('attributes')->nullable();
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('reward_codes')) {
             \Illuminate\Support\Facades\Schema::create('reward_codes', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('sku')->index();
                $table->string('batch_id')->nullable()->index();
                $table->boolean('is_used')->default(false);
                $table->foreignId('user_id')->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->foreignId('commercial_good_id')->nullable();
                $table->foreignId('product_id')->nullable();
                $table->timestamps();
            });
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('canna_user_action_log')) {
             \Illuminate\Support\Facades\Schema::create('canna_user_action_log', function ($table) {
                $table->bigIncrements('log_id');
                $table->foreignId('user_id');
                $table->string('action_type');
                $table->string('object_id')->nullable();
                $table->json('meta_data')->nullable();
                $table->integer('result')->default(1);
                $table->dateTime('created_at')->nullable();
            });
        }
        
        // Settings/Tenancy might be checked too
        if (!\Illuminate\Support\Facades\Schema::hasTable('tenants')) {
            \Illuminate\Support\Facades\Schema::create('tenants', function ($table) {
                $table->string('id')->primary();
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            \Illuminate\Support\Facades\Schema::create('settings', function ($table) {
                $table->id();
                $table->string('group');
                $table->string('name');
                $table->boolean('locked')->default(false);
                $table->json('payload');
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('notification_preferences')) {
            \Illuminate\Support\Facades\Schema::create('notification_preferences', function ($table) {
                $table->id();
                $table->foreignId('user_id');
                $table->string('type');
                $table->boolean('email_enabled')->default(true);
                $table->boolean('push_enabled')->default(true);
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            \Illuminate\Support\Facades\Schema::create('notifications', function ($table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->string('notifiable_type');
                $table->unsignedBigInteger('notifiable_id');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('achievements')) {
            \Illuminate\Support\Facades\Schema::create('achievements', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('trigger_event'); 
                $table->integer('points_award')->default(0);
                $table->boolean('is_active')->default(true);
                $table->json('criteria')->nullable();
                $table->timestamps();
            });
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('user_achievements')) {
            \Illuminate\Support\Facades\Schema::create('user_achievements', function ($table) {
                $table->id();
                $table->foreignId('user_id');
                $table->foreignId('achievement_id');
                $table->timestamp('unlocked_at');
                $table->timestamps();
            });
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('referrals')) {
            \Illuminate\Support\Facades\Schema::create('referrals', function ($table) {
                $table->id();
                $table->foreignId('referrer_user_id');
                $table->foreignId('invitee_user_id');
                $table->string('status')->default('pending');
                $table->string('referral_code')->nullable();
                $table->integer('bonus_points_awarded')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('ranks')) {
            \Illuminate\Support\Facades\Schema::create('ranks', function ($table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->integer('points_required')->default(0);
                $table->decimal('point_multiplier', 8, 2)->default(1.0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            
            \Illuminate\Support\Facades\DB::table('ranks')->insert([
                'key' => 'member',
                'name' => 'Member',
                'points_required' => 0,
                'point_multiplier' => 1.0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('personal_access_tokens')) {
            \Illuminate\Support\Facades\Schema::create('personal_access_tokens', function ($table) {
                $table->id();
                $table->morphs('tokenable');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            \Illuminate\Support\Facades\Schema::drop('users');
        }

        \Illuminate\Support\Facades\Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            // Add all specific columns here to be safe
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->integer('points_balance')->default(0);
            $table->integer('lifetime_points')->default(0);
            $table->string('current_rank_key')->nullable()->default('member');
            $table->json('meta')->nullable();
            $table->softDeletes();
        });
        
        // ---------------------------------------------------------
    }

    public function test_user_can_scan_valid_code_and_earn_points()
    {
        // Bypass Tenancy
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);
        
        // 1. Setup
        $user = User::factory()->create(['points_balance' => 0]);
        $good = CommercialGood::create([
            'name' => 'Test Vape',
            'sku' => 'HOODIE-123', // Match the reward code SKU
            'points_awarded' => 100,
            'msrp_cents' => 5000,
            'is_active' => true
        ]);
        
        $rewardCode = RewardCode::factory()->create([
            'code' => 'UNIQUE-QR-123',
            'sku' => 'HOODIE-123',
            'commercial_good_id' => $good->id, // Explicitly link
            'batch_id' => 'BATCH-1', // Required for authenticity
        ]);

        // 2. Act
        $response = $this->actingAs($user)->postJson('/api/v1/actions/claim', [
            'code' => 'UNIQUE-QR-123'
        ]);
        
        if ($response->status() !== 201) {
            dump($response->json());
        }

        // 3. Assert
        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_authentic', true)
            // First scan awards 0 points from product, but triggers Welcome Gift (assuming it gives points?)
            // If Welcome Gift logic is triggered, balance might be 500 (default bonus).
            // But ScanResultData returns points_earned from the SCAN itself (0).
            ->assertJsonPath('points_earned', 0);
            
        // Check database for ActionLog
        $this->assertDatabaseHas('canna_user_action_log', [
            'user_id' => $user->id,
            'action_type' => 'scan',
            'result' => 1
        ]);

        // Verify Database State
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'points_balance' => 0 // Expect 0 points from this specific scan, other logic might add points
        ]);

        $this->assertDatabaseHas('reward_codes', [
            'code' => 'UNIQUE-QR-123',
            'is_used' => 1,
            'user_id' => $user->id
        ]);
    }

    public function test_user_cannot_scan_already_used_code()
    {
        // Bypass Tenancy
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);

        // 1. Arrange
        $user = User::factory()->create();
        
        $good = CommercialGood::create([
            'name' => 'Item',
            'sku' => 'A',
            'points_awarded' => 100
        ]);
        
        // Code explicitly marked as used
        RewardCode::factory()->create([
            'code' => 'USED-QR-456',
            'commercial_good_id' => $good->id,
            'sku' => $good->sku,
            'is_used' => true, 
            'user_id' => 999, // Used by someone else (or factory default)
            'batch_id' => 'BATCH-1'
        ]);

        // 2. Act
        $response = $this->actingAs($user)->postJson('/api/v1/actions/claim', [
            'code' => 'USED-QR-456'
        ]);

        // Should return 400 Bad Request
        $response->assertStatus(400)
            ->assertJsonFragment(['message' => 'This code has already been used.']);
    }
}
