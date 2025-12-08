<?php

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * Manual Test Setup Script
 * Run this with: sail artisan tinker < setup-manual-test.php
 */

echo "\n=== Setting Up Manual Test Environment ===\n\n";

// Step 1: Create Welcome Gift Product
echo "Creating Welcome Gift Product...\n";
$welcomeGift = App\Models\RewardItem::create([
    'name' => 'Welcome T-Shirt',
    'sku' => 'GIFT-TSHIRT',
    'description' => 'Free welcome gift for new users',
    'points_cost' => 0,  // CRITICAL: 0 cost
    'points_award' => 0,
    'category_id' => 1,  // Adjust if needed
    'is_active' => true,
]);
echo "✓ Welcome Gift created (ID: {$welcomeGift->id})\n";

// Step 2: Update Settings to use this Welcome Gift
echo "Updating General Settings...\n";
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
echo "✓ Settings updated\n";

// Step 3: Create Referrer User
echo "Creating Referrer User...\n";
$referrer = App\Models\User::create([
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
echo "✓ Referrer created (ID: {$referrer->id}, Code: REF123)\n";

// Step 4: Create Invitee User with default address
echo "Creating Invitee User...\n";
$invitee = App\Models\User::create([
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
echo "✓ Invitee created (ID: {$invitee->id})\n";

// Create default address for invitee
echo "Creating default address for invitee...\n";
$address = App\Models\UserAddress::create([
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
echo "✓ Default address created\n";

// Step 5: Create Referral Link
echo "Creating Referral Link...\n";
$referral = App\Models\Referral::create([
    'referrer_user_id' => $referrer->id,
    'invitee_user_id' => $invitee->id,
    'status' => 'pending',  // IMPORTANT: Must be pending
]);
echo "✓ Referral link created (Status: pending)\n";

// Step 6: Create Scannable Product
echo "Creating Scannable Product...\n";
$scannableProduct = App\Models\RewardItem::create([
    'name' => 'Scannable Vape',
    'sku' => 'VAPE-001',
    'description' => 'Test product with 100 points',
    'points_cost' => 500,
    'points_award' => 100,  // Awards 100 points on scan
    'category_id' => 1,
    'is_active' => true,
]);
echo "✓ Scannable Product created (ID: {$scannableProduct->id})\n";

// Step 7: Create Reward Code
echo "Creating Reward Code...\n";
$rewardCode = App\Models\RewardCode::create([
    'code' => 'TEST-SCAN-' . Str::upper(Str::random(8)),
    'product_id' => $scannableProduct->id,
    'sku' => $scannableProduct->sku,
    'is_used' => false,
    'batch_id' => 'MANUAL-TEST-' . now()->timestamp,
]);
echo "✓ Reward Code created: {$rewardCode->code}\n";

echo "\n=== Setup Complete! ===\n\n";
echo "📝 Test Instructions:\n\n";
echo "1. Login as Invitee:\n";
echo "   POST http://localhost/api/v1/auth/login\n";
echo "   Body: {\"email\": \"invitee@test.com\", \"password\": \"password\"}\n\n";
echo "2. Scan Product:\n";
echo "   POST http://localhost/api/v1/actions/claim\n";
echo "   Authorization: Bearer [token from step 1]\n";
echo "   Body: {\"code\": \"{$rewardCode->code}\"}\n\n";
echo "3. Verify Results:\n";
echo "   - Check invitee points_balance = 100\n";
echo "   - Check orders table for Welcome Gift order\n";
echo "   - Check referrals table for status = 'converted'\n";
echo "   - Check reward_codes table for is_used = 1\n\n";
echo "🔑 Important IDs:\n";
echo "   - Welcome Gift Product ID: {$welcomeGift->id}\n";
echo "   - Referrer User ID: {$referrer->id}\n";
echo "   - Invitee User ID: {$invitee->id}\n";
echo "   - Scannable Product ID: {$scannableProduct->id}\n";
echo "   - Reward Code: {$rewardCode->code}\n\n";
