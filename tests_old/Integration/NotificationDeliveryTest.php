<?php

namespace Tests\Integration;

use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderShippedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_shipped_event_sends_email_when_preference_is_enabled(): void
    {
        Notification::fake();

        // Create a user with order updates enabled via email
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Create an order for the user
        $order = Order::factory()->create(['user_id' => $user->id]);

        // Dispatch the OrderStatusChanged event with shipped status
        event(new OrderStatusChanged($order, 'shipped', $order->status));

        // Assert that the notification was sent
        Notification::assertSentTo(
            $user,
            OrderShippedNotification::class
        );
    }

    public function test_order_shipped_event_does_not_send_email_when_preference_is_disabled(): void
    {
        Notification::fake();

        // Create a user with order updates disabled via email
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Disable email notifications for order updates
        $user->notificationPreferences()->create([
            'type' => 'order_updates',
            'email_enabled' => false,
            'push_enabled' => true,
        ]);

        // Create an order for the user
        $order = Order::factory()->create(['user_id' => $user->id]);

        // Dispatch the OrderStatusChanged event with shipped status
        event(new OrderStatusChanged($order, 'shipped', $order->status));

        // Assert that the email notification was NOT sent
        Notification::assertNotSentTo(
            $user,
            OrderShippedNotification::class,
            function ($notification, $channels, $notifiable) {
                return in_array('mail', $channels);
            }
        );

        // But the database notification should still be sent
        Notification::assertSentTo(
            $user,
            OrderShippedNotification::class,
            function ($notification, $channels, $notifiable) {
                return in_array('database', $channels);
            }
        );
    }

    public function test_notification_is_stored_in_the_database_channel(): void
    {
        // Create a user
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Create an order for the user
        $order = Order::factory()->create(['user_id' => $user->id]);

        // Send the notification directly
        $user->notify(new OrderShippedNotification($order));

        // Assert that the notification was stored in the database
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
        ]);
        
        $notification = $user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertArrayHasKey('title', $notification->data);
        $this->assertArrayHasKey('message', $notification->data);
        $this->assertArrayHasKey('link', $notification->data);
    }
}