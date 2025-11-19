<?php

namespace App\Notifications;

use App\Models\Achievement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AchievementUnlockedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $achievement;
    
    // Define a constant for the preference type
    const NOTIFICATION_TYPE = 'achievements';

    public function __construct(Achievement $achievement)
    {
        $this->achievement = $achievement;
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
        return (new MailMessage)
                    ->subject('Achievement Unlocked - ' . $this->achievement->title)
                    ->line("Congratulations! You've unlocked the '{$this->achievement->title}' achievement.")
                    ->line('Points Reward: ' . $this->achievement->points_reward)
                    ->line('Thank you for using CannaRewards!')
                    ->action('View Achievement', url('/achievements/' . $this->achievement->achievement_key));
    }

    public function toDatabase($notifiable): array
    {
        // Payload for the in-app notification center
        return [
            'title' => 'Achievement Unlocked!',
            'message' => "Congratulations! You've unlocked the '{$this->achievement->title}' achievement.",
            'achievement_key' => $this->achievement->achievement_key,
            'achievement_title' => $this->achievement->title,
            'points_reward' => $this->achievement->points_reward,
            'icon_url' => $this->achievement->icon_url,
            'link' => "/achievements/{$this->achievement->achievement_key}", // Frontend link
        ];
    }
}