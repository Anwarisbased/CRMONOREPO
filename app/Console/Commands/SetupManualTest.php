<?php

namespace App\Console\Commands;

use App\Models\Referral;
use App\Models\RewardCode;
use App\Models\RewardItem;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SetupManualTest extends Command
{
    protected $signature = 'test:manual-setup';

    protected $description = 'Set up test data for manual Postman validation';

    public function handle()
    {
        $this->info('=== Setting Up Manual Test Environment ===');
        $this->newLine();

        // Clean up existing test data
        $this->info('Cleaning up existing test data...');
        User::whereIn('email', ['referrer@test.com', 'invitee@test.com'])->forceDelete();
        RewardItem::where('sku', 'GIFT-TSHIRT')->forceDelete();
        RewardItem::where('sku', 'VAPE-001')->forceDelete();
        $this->line('✓ Cleanup complete');
        $this->newLine();

        // Step 1: Create Welcome Gift Product
        $this->info('Creating Welcome Gift Product...');
        $welcomeGift = RewardItem::create([
            'name' => 'Welcome T-Shirt',
            'sku' => 'GIFT-TSHIRT',
            'description' => 'Free welcome gift for new users',
            'points_cost' => 0,  // CRITICAL: 0 cost
            'points_award' => 0,
            'category_id' => 1,
            'is_active' => true,
        ]);
        $this->line("✓ Welcome Gift created (ID: {$welcomeGift->id})");

        // Step 2: Update Settings
        $this->info('Updating General Settings...');
        DB::table('settings')->updateOrInsert(
            ['group' => 'general', 'name' => 'App\\Settings\\GeneralSettings'],
            [
                'payload' => json_encode([
                    'frontendUrl' => 'http://localhost:3000',
                    'supportEmail' => 'support@test.com',
                    'welcomeRewardProductId' => $welcomeGift->id,
                    'referralSignupGiftId' => null,
                    'referralBannerText' => '🎁 Earn More By Inviting Your Friends',
                    'pointsName' => 'Points',
                    'rankName' => 'Rank',
                    'welcomeHeaderText' => 'Welcome, {firstName}',
                    'scanButtonCta' => 'Scan Product',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        app('cache')->forget('spatie.laravel-settings.general');
        $this->line('✓ Settings updated');

        // Step 3: Create Referrer User
        $this->info('Creating Referrer User...');
        $referrer = User::create([
            'name' => 'Referrer User',
            'first_name' => 'Referrer',
            'last_name' => 'User',
            'email' => 'referrer@test.com',
            'password' => bcrypt('password'),
            'phone_number' => '+1234567890',
            'referral_code' => 'REF123',
            'current_rank_key' => 'bronze',
            'points_balance' => 1000,
            'lifetime_points' => 1000,
        ]);
        $this->line("✓ Referrer created (ID: {$referrer->id}, Code: REF123)");

        // Step 4: Create Invitee User
        $this->info('Creating Invitee User...');
        $invitee = User::create([
            'name' => 'Invitee User',
            'first_name' => 'Invitee',
            'last_name' => 'User',
            'email' => 'invitee@test.com',
            'password' => bcrypt('password'),
            'phone_number' => '+1987654321',
            'referred_by_user_id' => $referrer->id,
            'current_rank_key' => 'member',
            'points_balance' => 0,
            'lifetime_points' => 0,
        ]);
        $this->line("✓ Invitee created (ID: {$invitee->id})");

        // Create default address
        $this->info('Creating default address for invitee...');
        $address = UserAddress::create([
            'user_id' => $invitee->id,
            'first_name' => 'Invitee',
            'last_name' => 'User',
            'address_1' => '123 Test Street',
            'address_2' => null,
            'city' => 'Phoenix',
            'state' => 'AZ',
            'postal_code' => '85001',
            'country' => 'US',
            'phone' => '+1987654321',
            'is_default' => true,
        ]);
        $this->line('✓ Default address created');

        // Step 5: Create Referral Link
        $this->info('Creating Referral Link...');
        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => $invitee->id,
            'referral_code' => $referrer->referral_code,
            'status' => 'pending',
        ]);
        $this->line('✓ Referral link created (Status: pending)');

        // Step 6: Create Scannable Product
        $this->info('Creating Scannable Product...');
        $scannableProduct = RewardItem::create([
            'name' => 'Scannable Vape',
            'sku' => 'VAPE-001',
            'description' => 'Test product with 100 points',
            'points_cost' => 500,
            'points_award' => 100,
            'category_id' => 1,
            'is_active' => true,
        ]);
        $this->line("✓ Scannable Product created (ID: {$scannableProduct->id})");

        // Step 7: Create Reward Code
        $this->info('Creating Reward Code...');
        $rewardCode = RewardCode::create([
            'code' => 'TEST-SCAN-'.Str::upper(Str::random(8)),
            'product_id' => $scannableProduct->id,
            'sku' => $scannableProduct->sku,
            'is_used' => false,
            'batch_id' => 'MANUAL-TEST-'.now()->timestamp,
        ]);
        $this->line("✓ Reward Code created: {$rewardCode->code}");

        $this->newLine();
        $this->info('=== Setup Complete! ===');
        $this->newLine();

        $this->line('📝 <fg=yellow>Postman Test Instructions:</>');
        $this->newLine();
        $this->line('<fg=cyan>Step 1: Login as Invitee</>');
        $this->line('  POST http://localhost/api/v1/auth/login');
        $this->line('  Body: {"email": "invitee@test.com", "password": "password"}');
        $this->newLine();
        $this->line('<fg=cyan>Step 2: Scan Product</>');
        $this->line('  POST http://localhost/api/v1/actions/claim');
        $this->line('  Authorization: Bearer [token from step 1]');
        $this->line("  Body: {\"code\": \"{$rewardCode->code}\"}");
        $this->newLine();
        $this->line('<fg=cyan>Step 3: Verify Results</>');
        $this->line('  ✓ Check invitee points_balance = 100');
        $this->line('  ✓ Check orders table for Welcome Gift order');
        $this->line('  ✓ Check referrals table for status = converted');
        $this->line('  ✓ Check reward_codes table for is_used = 1');
        $this->newLine();
        $this->line('🔑 <fg=yellow>Important Values:</>');
        $this->line("  - Welcome Gift Product ID: {$welcomeGift->id}");
        $this->line("  - Referrer User ID: {$referrer->id}");
        $this->line("  - Invitee User ID: {$invitee->id}");
        $this->line("  - Scannable Product ID: {$scannableProduct->id}");
        $this->line("  - <fg=green>Reward Code: {$rewardCode->code}</>");

        return 0;
    }
}
