<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Referral;
use App\Models\CommercialGood;
use App\Models\RewardCode;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReferralSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Manual Schema Setup
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('referrals')) {
            \Illuminate\Support\Facades\Schema::create('referrals', function ($table) {
                $table->id();
                $table->foreignId('referrer_user_id');
                $table->foreignId('invitee_user_id');
                $table->string('status')->default('pending'); // pending, converted
                $table->string('referral_code')->nullable();
                $table->integer('bonus_points_awarded')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('commercial_goods')) {
            \Illuminate\Support\Facades\Schema::create('commercial_goods', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('sku');
                $table->integer('points_awarded')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('reward_codes')) {
             \Illuminate\Support\Facades\Schema::create('reward_codes', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('sku')->index();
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
            
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('referral_code')->nullable();
            $table->string('phone_number')->nullable();
            $table->foreignId('referred_by_user_id')->nullable();
            $table->integer('points_balance')->default(0);
            $table->integer('lifetime_points')->default(0);
            $table->string('current_rank_key')->nullable()->default('member');
            $table->json('meta')->nullable();
            $table->softDeletes();
        });
    }

    public function test_registration_with_referral_code_creates_pending_link()
    {
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);

        // 1. Create Referrer
        $referrer = User::factory()->create([
            'referral_code' => 'REF-KING'
        ]);

        // 2. Act: Register new user (Invitee)
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'invitee@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123', // usually required
            'agreed_to_terms' => true,
            'referral_code_used' => 'REF-KING' // Using the code
        ]);

        $response->assertStatus(201);

        // 3. Assert: Link exists but is PENDING
        $this->assertDatabaseHas('referrals', [
            'referrer_user_id' => $referrer->id,
            'status' => 'pending'
        ]);
        
        // Assert: Invitee has correct referred_by_user_id
        $invitee = User::where('email', 'invitee@test.com')->first();
        $this->assertEquals($referrer->id, $invitee->referred_by_user_id);
    }

    public function test_first_scan_converts_referral_and_awards_bonus()
    {
         $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);

        // 1. Setup Linked Users
        $referrer = User::factory()->create(['points_balance' => 0]);
        $invitee = User::factory()->create(['referred_by_user_id' => $referrer->id]);
        
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'status' => 'pending'
        ]);

        // 2. Setup Product for Scan
        $good = CommercialGood::create(['name' => 'Vape', 'sku' => 'X', 'points_awarded' => 100]);
        $code = RewardCode::create([
            'code' => 'QR-1', 
            'commercial_good_id' => $good->id, 
            'sku' => $good->sku,
            'is_used' => false
        ]);

        // 3. Act: Invitee performs FIRST scan
        $this->actingAs($invitee)->postJson('/api/v1/actions/claim', ['code' => 'QR-1']);

        // 4. Assert: Referral Converted
        $this->assertDatabaseHas('referrals', [
            'invitee_user_id' => $invitee->id,
            'status' => 'converted'
        ]);

        // 5. Assert: Referrer got bonus points (Default 500)
        $this->assertDatabaseHas('users', [
            'id' => $referrer->id,
            'points_balance' => 500
        ]);
    }
}
