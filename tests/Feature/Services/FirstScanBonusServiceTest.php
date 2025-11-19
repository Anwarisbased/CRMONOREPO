<?php

namespace Tests\Feature\Services;

use App\Models\Product;
use App\Models\User;
use App\Services\RedemptionService;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class FirstScanBonusServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_correctly_awards_the_welcome_gift_using_the_redemption_service()
    {
        // 1. Arrange
    $user = User::factory()->create();
        $welcomeGiftProduct = Product::factory()->create(['points_cost' => 0]);

        // Mock the RedemptionService to ensure it gets called correctly
        $redemptionServiceMock = $this->mock(RedemptionService::class);
        $redemptionServiceMock->shouldReceive('processRedemption')
            ->once()
            ->with(
                Mockery::on(fn ($argUser) => $argUser->is($user)), // Assert the correct user is passed
                $welcomeGiftProduct->id,                             // Assert the correct product ID is passed
                null                                                 // Assert null is passed for shipping
            );

        // 2. Setup the setting
        // Update the settings in the database
        \Illuminate\Support\Facades\DB::table('settings')->upsert([
            'name' => GeneralSettings::class,
            'group' => 'general',
            'payload' => json_encode([
                'frontendUrl' => 'http://localhost',
                'supportEmail' => 'support@example.com',
                'welcomeRewardProductId' => $welcomeGiftProduct->id,
                'referralSignupGiftId' => null,
                'referralBannerText' => '🎁 Earn More By Inviting Your Friends',
                'pointsName' => 'Points',
                'rankName' => 'Rank',
                'welcomeHeaderText' => 'Welcome, {firstName}',
                'scanButtonCta' => 'Scan Product',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ], ['name'], ['payload', 'updated_at']);

        // 3. Clear settings cache and all related service instances to ensure fresh instances are loaded
        \Illuminate\Support\Facades\Cache::forget('spatie.laravel-settings.' . GeneralSettings::class);
    $this->app->forgetInstance(GeneralSettings::class);
    // Ensure the service is resolved after mocks/settings are bound so the mocked
    // RedemptionService is injected into a fresh service instance.
    $this->app->forgetInstance(\App\Services\FirstScanBonusService::class);
    // Also bind an explicit GeneralSettings instance so the service sees the
    // expected welcome reward ID immediately (avoids any settings caching issues
    // in the container during tests).
    $settingsInstance = new \App\Settings\GeneralSettings();
    $settingsInstance->welcomeRewardProductId = $welcomeGiftProduct->id;
    $this->app->instance(\App\Settings\GeneralSettings::class, $settingsInstance);

    // 4. Act
    // Instantiate the service directly and call the award method
    $service = app(\App\Services\FirstScanBonusService::class);
    $service->awardWelcomeGift($user);

        // 5. Assert
        // The assertion is handled automatically by the Mockery expectation:
        // ->once() ensures the method was called exactly one time.
    }

    /** @test */
    public function it_does_not_award_a_gift_if_the_setting_is_not_configured()
    {
        // 1. Arrange
    $user = User::factory()->create();

        // Mock the RedemptionService, expecting it NOT to be called
        $redemptionServiceMock = $this->mock(RedemptionService::class);
        $redemptionServiceMock->shouldNotReceive('processRedemption');

        // Ensure the setting is null or 0
        \Illuminate\Support\Facades\DB::table('settings')->upsert([
            'name' => GeneralSettings::class,
            'group' => 'general',
            'payload' => json_encode([
                'frontendUrl' => 'http://localhost',
                'supportEmail' => 'support@example.com',
                'welcomeRewardProductId' => null, // Setting is null
                'referralSignupGiftId' => null,
                'referralBannerText' => '🎁 Earn More By Inviting Your Friends',
                'pointsName' => 'Points',
                'rankName' => 'Rank',
                'welcomeHeaderText' => 'Welcome, {firstName}',
                'scanButtonCta' => 'Scan Product',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ], ['name'], ['payload', 'updated_at']);
        
    // Clear settings cache and all related service instances to ensure fresh instances are loaded
    \Illuminate\Support\Facades\Cache::forget('spatie.laravel-settings.' . GeneralSettings::class);
    $this->app->forgetInstance(GeneralSettings::class);
    // Ensure the service is resolved after mocks/settings are bound so the mocked
    // RedemptionService is injected into a fresh service instance.
    $this->app->forgetInstance(\App\Services\FirstScanBonusService::class);
    // Bind an explicit GeneralSettings instance with a null welcome reward
    // to make sure the service sees the configuration.
    $settingsInstance = new \App\Settings\GeneralSettings();
    $settingsInstance->welcomeRewardProductId = null;
    $this->app->instance(\App\Settings\GeneralSettings::class, $settingsInstance);
        

    // 2. Act
    // Instantiate the service directly and call the award method
    $service = app(\App\Services\FirstScanBonusService::class);
    $service->awardWelcomeGift($user);

        // 3. Assert (handled by shouldNotReceive expectation)
    }
}