<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserNotification extends Notification
{
    use Queueable;

    public $message;
    public $url;
    public $metadata;

    /**
     * Create a new notification instance.
     */
    public function __construct($message, $url, $metadata = [])
    {
        $this->message = $message;
        $this->url = $url ?? '';
        $this->metadata = $metadata;
    }

    /**
     * Get the delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation.
     */
    public function toArray(object $notifiable): array
    {
        return array_merge([
            'message' => $this->message,
            'url' => $this->url,
        ], $this->metadata);
    }
}
