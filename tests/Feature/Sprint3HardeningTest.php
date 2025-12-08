<?php

namespace Tests\Feature;

use App\Models\CommercialGood;
use App\Models\RewardItem;
use App\Models\User;
use App\Models\Rank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Sprint3HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Manually create tables to bypass migration conflicts in this test environment
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('ranks')) {
            \Illuminate\Support\Facades\Schema::create('ranks', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('key');
                $table->integer('points_required')->default(0);
                $table->decimal('point_multiplier', 8, 2)->default(1.0);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
        
        if (!\Illuminate\Support\Facades\Schema::hasTable('reward_items')) {
             \Illuminate\Support\Facades\Schema::create('reward_items', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('sku');
                $table->integer('points_cost')->nullable(); // nullable as per Data logic
                $table->integer('cost_basis_cents')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('category_id')->nullable();
                $table->json('image_urls')->nullable();
                $table->text('description')->nullable();
                $table->text('short_description')->nullable();
                $table->string('product_form')->nullable();
                $table->string('marketing_snippet')->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_new')->default(false);
                $table->integer('points_award')->default(0); // Legacy field mapped
                $table->timestamp('available_from')->nullable();
                $table->timestamp('available_until')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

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
        
         // Ensure users table has necessary fields if migrated from central (which might lack rank/points fields)
         if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            \Illuminate\Support\Facades\Schema::table('users', function ($table) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'lifetime_points')) {
                    $table->integer('lifetime_points')->default(0);
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'points_balance')) {
                    $table->integer('points_balance')->default(0);
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'current_rank_key')) {
                    $table->string('current_rank_key')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'first_name')) {
                    $table->string('first_name')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_name')) {
                    $table->string('last_name')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'referral_code')) {
                    $table->string('referral_code')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'feature_flags')) {
                    $table->json('feature_flags')->nullable();
                }
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
         }
         
         if (!\Illuminate\Support\Facades\Schema::hasTable('achievements')) {
            \Illuminate\Support\Facades\Schema::create('achievements', function ($table) {
                $table->id();
                $table->string('achievement_key')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('icon_url')->nullable();
                $table->integer('points_reward')->default(0);
                $table->json('conditions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
         }

         if (!\Illuminate\Support\Facades\Schema::hasTable('user_addresses')) {
            \Illuminate\Support\Facades\Schema::create('user_addresses', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('label')->nullable();
                $table->string('first_name');
                $table->string('last_name');
                $table->string('address_1');
                $table->string('address_2')->nullable();
                $table->string('city');
                $table->string('state');
                $table->string('postal_code');
                $table->string('country')->default('US');
                $table->string('phone')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
         }
         
         if (!\Illuminate\Support\Facades\Schema::hasTable('product_categories')) {
             \Illuminate\Support\Facades\Schema::create("product_categories", function ($table) {
                $table->id();
                $table->string("name");
                $table->string("slug")->unique();
                $table->text("description")->nullable();
                $table->unsignedBigInteger("parent_id")->nullable();
                $table->integer("sort_order")->default(0);
                $table->boolean("is_active")->default(true);
                $table->timestamps();
            });
         }
         
         if (!\Illuminate\Support\Facades\Schema::hasTable('product_variants')) {
            \Illuminate\Support\Facades\Schema::create('product_variants', function ($table) {
                $table->id();
                // Link to reward_items instead of products since products table is gone/renamed
                $table->foreignId('product_id')->references('id')->on('reward_items')->onDelete('cascade');
                $table->string('sku')->nullable();
                $table->string('size')->nullable();
                $table->string('color')->nullable();
                $table->string('material')->nullable();
                $table->integer('stock_quantity')->default(0);
                $table->unsignedInteger('points_cost')->nullable();
                $table->boolean('is_active')->default(true);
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
            
            // Insert default settings
             \DB::table('settings')->insert([
                'group' => 'general', 
                'name' => \App\Settings\GeneralSettings::class,
                'payload' => json_encode([
                    'siteName' => 'CannaRewards',
                    'pointsName' => 'Coins',
                    'rankName' => 'Level',
                    'welcomeHeaderText' => 'Welcome',
                    'scanButtonCta' => 'Scan',
                    'logoUrl' => 'http://example.com/logo.png',
                    'heroBannerUrl' => 'http://example.com/banner.jpg',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_config_endpoint_returns_correct_structure()
    {
        $this->withoutExceptionHandling();
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);
        
        // Mock some settings if needed, or rely on defaults handle in controller
        // We'll set some config values to be sure
        Config::set('canna_rewards_options.theme_primary', '#testcolor');

        $response = $this->getJson('/api/v1/config');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'settings' => [
                'brand_personality' => [
                    'points_name',
                    'rank_name',
                    'welcome_header',
                ],
                'theme' => [
                    'primary_color',
                    'secondary_color',
                    'font_family_url',
                    'border_radius',
                    'mode',
                ],
            ],
            'assets' => [
                'logo_url',
                'hero_banner_url',
            ],
        ]);
        
        $response->assertJsonFragment(['primary_color' => '#testcolor']);
    }

    public function test_user_session_endpoint_includes_rank_progress()
    {
        $this->withoutExceptionHandling();
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);
        
        // Create user with some points and rank
        $rank = Rank::factory()->create([
            'key' => 'member', 
            'name' => 'Member', 
            'points_required' => 0
        ]);
        $nextRank = Rank::factory()->create([
            'key' => 'gold', 
            'name' => 'Gold', 
            'points_required' => 1000
        ]);
        
        $user = User::factory()->create([
            'lifetime_points' => 500,
            'current_rank_key' => 'member',
        ]);
        
        $response = $this->actingAs($user)->getJson('/api/v1/user');

        $response->assertStatus(200);
        
        // Check rank_progress structure
        $response->assertJsonStructure([
            'rank_progress' => [
                'current_rank',
                'next_rank',
                'points_required_for_next',
                'points_earned_lifetime',
                'progress_percentage',
                'is_max_rank',
            ]
        ]);
        
        // 500 / 1000 = 50%
        $response->assertJsonFragment([
            'current_rank' => 'Member',
            'next_rank' => 'Gold',
            'points_earned_lifetime' => 500,
            'points_required_for_next' => 1000,
            'progress_percentage' => 50,
            'is_max_rank' => false,
        ]);
    }

    public function test_catalog_endpoint_returns_rewards()
    {
        $this->withoutExceptionHandling();
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);
        
        \Illuminate\Support\Facades\Cache::flush();

        // Create Category
        $category = \App\Models\ProductCategory::create([
            'name' => 'Test Category',
            'slug' => 'test-cat',
            'is_active' => true,
        ]);

        // Create a RewardItem
        $reward = RewardItem::create([
            'name' => 'Test Reward',
            'sku' => 'REW-001',
            'is_active' => true,
            'category_id' => $category->id,
            'points_cost' => 1000,
            'cost_basis_cents' => 5000,
            'available_from' => null,
            'available_until' => null,
        ]);
        
        $response = $this->getJson('/api/v1/catalog?type=reward');

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'name' => 'Test Reward',
            'fair_market_value_display' => '$50.00 Value',
        ]);
        // Should NOT have msrp_display
         $this->assertNull($response->json('data.0.msrp_display'));
    }

    public function test_catalog_endpoint_returns_goods()
    {
        $this->withoutExceptionHandling();
        $this->withoutMiddleware([
            \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
            \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,
        ]);

        // Create a CommercialGood
        $good = CommercialGood::create([
            'name' => 'Test Good',
            'sku' => 'GOOD-001',
            'msrp_cents' => 2000, // $20.00
            'points_awarded' => 100,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/catalog?type=good');

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'name' => 'Test Good',
            'msrp_display' => '$20.00',
        ]);
        // Should NOT have fair_market_value_display
        $this->assertNull($response->json('data.0.fair_market_value_display'));
    }
}
