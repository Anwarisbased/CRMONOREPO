<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected Order $order;
    
    // Define a constant for the preference type
    const NOTIFICATION_TYPE = 'order_updates';

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Determine which channels to send on based on user preferences.
     */
    public function via($notifiable): array
    {
        $channels = ['database']; // Always send to in-app notification center

        if ($notifiable->prefersNotification(self::NOTIFICATION_TYPE, 'email')) {
            $channels[] = 'mail';
        }
        if ($notifiable->prefersNotification(self::NOTIFICATION_TYPE, 'push')) {
            // This assumes a push notification channel like 'fcm' is configured
            // $channels[] = 'fcm';
        }

        return $channels;
    }

    public function toMail($notifiable): MailMessage
    {
        $frontendUrl = config('app.frontend_url');
        return (new MailMessage)
                    ->subject('Order Confirmation - ' . $this->order->order_number)
                    ->line('Your redemption order has been successfully processed!')
                    ->line('Order Number: ' . $this->order->order_number)
                    ->line('Points Deducted: ' . $this->order->points_cost)
                    ->line('Status: ' . $this->order->status->value)
                    ->line('Thank you for using CannaRewards!')
                    ->action('View Order', $frontendUrl . '/orders/' . $this->order->id);
    }

    public function toDatabase($notifiable): array
    {
        // Payload for the in-app notification center
        return [
            'title' => 'Order Confirmed!',
            'message' => "Your order #{$this->order->order_number} has been successfully processed.",
            'link' => "/orders/{$this->order->id}", // Frontend link
        ];
    }
}