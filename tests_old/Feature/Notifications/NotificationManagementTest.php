<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\OrderShippedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_in_app_notifications(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Create some notifications for the user
        $user->notify(new OrderShippedNotification(
            \App\Models\Order::factory()->create(['user_id' => $user->id])
        ));
        $user->notify(new OrderShippedNotification(
            \App\Models\Order::factory()->create(['user_id' => $user->id])
        ));

    $response = $this->getJson('/api/v1/notifications');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Notifications retrieved successfully'
                 ]);

        // Check that we got 2 notifications
        $data = $response->json('data');
        $this->assertCount(2, $data['data']);
    }

    public function test_user_can_mark_a_notification_as_read(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Create a notification for the user
        $user->notify(new OrderShippedNotification(
            \App\Models\Order::factory()->create(['user_id' => $user->id])
        ));

        // Get the notification
        $notification = $user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);

        // Mark the notification as read
    $response = $this->postJson("/api/v1/notifications/{$notification->id}/read");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Notification marked as read successfully'
                 ]);

        // Refresh the notification and check if it's marked as read
        $notification->refresh();
        $this->assertNotNull($notification->read_at);
    }
}