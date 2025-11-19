<?php

namespace Tests\Feature\Services;

use App\Models\Referral;
use App\Models\User;
use App\Services\ReferralNudgeService;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReferralNudgeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_nudge_message_with_referrer_and_code(): void
    {
        $referrer = User::factory()->create([
            'first_name' => 'John',
            'referral_code' => 'ABC123',
        ]);

        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => null,
            'referral_code' => null,
            'status' => 'pending',
        ]);

        // Ensure the frontend URL is set in settings
        $settingsInstance = new GeneralSettings();
        $settingsInstance->frontendUrl = 'http://frontend.test';
        \Illuminate\Support\Facades\DB::table('settings')->upsert([
            'name' => GeneralSettings::class,
            'group' => 'general',
            'payload' => json_encode(['frontendUrl' => 'http://frontend.test']),
            'created_at' => now(),
            'updated_at' => now(),
        ], ['name'], ['payload', 'updated_at']);

        \Illuminate\Support\Facades\Cache::forget('spatie.laravel-settings.' . GeneralSettings::class);
        $this->app->forgetInstance(GeneralSettings::class);
        $this->app->instance(GeneralSettings::class, $settingsInstance);

        $service = app(ReferralNudgeService::class);

        $result = $service->generateNudgeMessage($referral);

        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('text', $result);
        $this->assertArrayHasKey('url', $result);

        $this->assertStringContainsString('John', $result['title']);
        $this->assertStringContainsString('ABC123', $result['url']);
    }

    public function test_generate_nudge_message_when_referrer_missing(): void
    {
        $referral = Referral::create([
            'referrer_user_id' => null,
            'invitee_user_id' => null,
            'referral_code' => null,
            'status' => 'pending',
        ]);

        $settingsInstance = new GeneralSettings();
        $settingsInstance->frontendUrl = 'http://frontend.test';
        \Illuminate\Support\Facades\DB::table('settings')->upsert([
            'name' => GeneralSettings::class,
            'group' => 'general',
            'payload' => json_encode(['frontendUrl' => 'http://frontend.test']),
            'created_at' => now(),
            'updated_at' => now(),
        ], ['name'], ['payload', 'updated_at']);

        \Illuminate\Support\Facades\Cache::forget('spatie.laravel-settings.' . GeneralSettings::class);
        $this->app->forgetInstance(GeneralSettings::class);
        $this->app->instance(GeneralSettings::class, $settingsInstance);

        $service = app(ReferralNudgeService::class);
        $result = $service->generateNudgeMessage($referral);

        $this->assertStringContainsString('A friend', $result['title']);
        $this->assertEquals('http://frontend.test/register', $result['url']);
        $this->assertStringNotContainsString('?ref=', $result['url']);
    }

    public function test_generate_nudge_message_throws_if_not_pending(): void
    {
        $referrer = User::factory()->create([
            'first_name' => 'John',
            'referral_code' => 'ABC123',
        ]);

        $referral = Referral::create([
            'referrer_user_id' => $referrer->id,
            'invitee_user_id' => null,
            'referral_code' => null,
            'status' => 'converted',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $service = new ReferralNudgeService();
        $service->generateNudgeMessage($referral);
    }
}
