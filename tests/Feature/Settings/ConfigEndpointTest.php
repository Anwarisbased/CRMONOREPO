<?php

namespace Tests\Feature\Settings;

use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConfigEndpointTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_the_application_configuration_correctly(): void
    {
    // Make a GET request to the /api/v1/config endpoint
    $response = $this->getJson('/api/v1/config');

        // Assert a 200 OK status
        $response->assertStatus(200);

        // Assert that the JSON response has the expected structure
        $response->assertJsonStructure([
            'settings' => [
                'brand_personality',
                'theme',
            ],
            'all_ranks',
            'all_achievements',
        ]);

        // Assert that a specific value from the settings is correct (using default value)
        $response->assertJsonPath('settings.brand_personality.points_name', 'Points');
    }
}