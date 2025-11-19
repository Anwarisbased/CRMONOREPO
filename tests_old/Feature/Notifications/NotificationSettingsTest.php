<?php

namespace Tests\Feature\Notifications;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_fetch_their_notification_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

    $response = $this->getJson('/api/v1/notifications/settings');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Notification settings retrieved successfully'
                 ]);

        $data = $response->json('data');
        $this->assertIsArray($data);
        
        // Should contain all available notification types with default values
        $expectedTypes = [
            'order_updates',
            'promotions',
            'achievements',
            'referrals',
            'account_security',
            'system_notifications'
        ];
        
        foreach ($expectedTypes as $type) {
            $found = collect($data)->firstWhere('type', $type);
            $this->assertNotNull($found);
            $this->assertTrue($found['email_enabled']);
            $this->assertTrue($found['push_enabled']);
        }
    }

    public function test_user_can_update_their_notification_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $settings = [
            [
                'type' => 'promotions',
                'email_enabled' => false,
                'push_enabled' => true,
            ],
            [
                'type' => 'order_updates',
                'email_enabled' => true,
                'push_enabled' => false,
            ]
        ];

        $response = $this->putJson('/api/v1/notifications/settings', [
            'settings' => $settings
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Notification settings updated successfully'
                 ]);

        // Verify the settings were saved in the database
        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'type' => 'promotions',
            'email_enabled' => false,
            'push_enabled' => true,
        ]);

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'type' => 'order_updates',
            'email_enabled' => true,
            'push_enabled' => false,
        ]);

        // Verify that the user preferences were updated correctly
        $user->refresh();
        $this->assertFalse($user->prefersNotification('promotions', 'email'));
        $this->assertTrue($user->prefersNotification('promotions', 'push'));
        $this->assertTrue($user->prefersNotification('order_updates', 'email'));
        $this->assertFalse($user->prefersNotification('order_updates', 'push'));
    }
}