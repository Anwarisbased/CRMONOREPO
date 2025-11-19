<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReferralBonusAwardedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $points;
    protected $invitee;
    
    // Define a constant for the preference type
    const NOTIFICATION_TYPE = 'referrals';

    /**
     * Create a new notification instance.
     */
    public function __construct(int $points, User $invitee)
    {
        $this->points = $points;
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
                    ->subject('Congratulations! You earned referral bonus points')
                    ->greeting('Hello!')
                    ->line("You've earned {$this->points} bonus points for referring {$this->invitee->email}.")
                    ->line('Thank you for participating in our referral program!')
                    ->action('View Your Points', url('/dashboard'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Referral Bonus Awarded!',
            'message' => "You've earned {$this->points} bonus points for referring {$this->invitee->email}",
            'points' => $this->points,
            'invitee_email' => $this->invitee->email,
            'type' => 'referral_bonus_awarded',
            'link' => '/dashboard', // Frontend link
        ];
    }
}
