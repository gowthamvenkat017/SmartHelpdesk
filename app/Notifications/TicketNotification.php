<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TicketNotification extends Notification
{
    use Queueable;

    private $message;
    private $ticketId;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $message, int $ticketId)
    {
        $this->message = $message;
        $this->ticketId = $ticketId;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'ticket_id' => $this->ticketId,
        ];
    }
}
