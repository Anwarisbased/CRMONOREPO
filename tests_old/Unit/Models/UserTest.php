<?php

namespace Tests\Unit\Models;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_prefers_notification_helper_returns_true_by_default(): void
    {
        $user = User::factory()->create();

        // User has no preferences set - should return true by default
        $this->assertTrue($user->prefersNotification('promotions', 'email'));
        $this->assertTrue($user->prefersNotification('order_updates', 'push'));
    }

    public function test_prefers_notification_helper_returns_false_when_disabled(): void
    {
        $user = User::factory()->create();

        // Create a preference to disable promotions via email
        NotificationPreference::create([
            'user_id' => $user->id,
            'type' => 'promotions',
            'email_enabled' => false,
            'push_enabled' => true,
        ]);

        // Should return false for email but true for push
        $this->assertFalse($user->prefersNotification('promotions', 'email'));
        $this->assertTrue($user->prefersNotification('promotions', 'push'));

        // Other notification types should still return true by default
        $this->assertTrue($user->prefersNotification('order_updates', 'email'));
    }
}