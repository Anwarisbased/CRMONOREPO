<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AdminSupportTicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(protected SupportTicket $ticket)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Support Ticket: ' . $this->ticket->reason)
            ->line('A new support ticket has been submitted.')
            ->line('From: ' . $this->ticket->name . ' (' . $this->ticket->email . ')')
            ->line('Reason: ' . $this->ticket->reason)
            ->line('Message:')
            ->line($this->ticket->message)
            ->action('View Support Ticket', url('/admin/support-tickets/' . $this->ticket->id));
    }
}