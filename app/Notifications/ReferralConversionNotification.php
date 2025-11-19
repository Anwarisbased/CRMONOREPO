<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReferralConversionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $invitee;
    
    // Define a constant for the preference type
    const NOTIFICATION_TYPE = 'referrals';

    /**
     * Create a new notification instance.
     */
    public function __construct(User $invitee)
    {
        $this->invitee = $invitee;
    }

    /**
     * Determine which channels to send on based on user preferences.
     */
    public function via(object $notifiable): array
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Great news! Someone you referred just converted')
                    ->greeting('Hello!')
                    ->line("{$this->invitee->email} has just converted after signing up with your referral code!")
                    ->line('Thank you for participating in our referral program.')
                    ->action('View Your Referrals', url('/dashboard/referrals'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Referral Converted!',
            'message' => "{$this->invitee->email} has just converted after signing up with your referral code!",
            'invitee_email' => $this->invitee->email,
            'type' => 'referral_converted',
            'link' => '/dashboard/referrals', // Frontend link
        ];
    }
}
