<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderShippedNotification extends Notification implements ShouldQueue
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
        $mailMessage = (new MailMessage)
                    ->subject('Order Shipped - ' . $this->order->order_number)
                    ->line('Your order has been shipped!')
                    ->line('Order Number: ' . $this->order->order_number)
                    ->line('Status: ' . $this->order->status);

        if ($this->order->tracking_number) {
            $mailMessage->line('Tracking Number: ' . $this->order->tracking_number);
        }

        $frontendUrl = config('app.frontend_url');
        return $mailMessage
                ->action('Track Order', $frontendUrl . '/orders/' . $this->order->id . '/tracking')
                ->line('Thank you for using CannaRewards!');
    }

    public function toDatabase($notifiable): array
    {
        // Payload for the in-app notification center
        return [
            'title' => 'Your Order Has Shipped!',
            'message' => "Your order #{$this->order->order_number} is on its way.",
            'link' => "/orders/{$this->order->id}", // Frontend link
        ];
    }
}