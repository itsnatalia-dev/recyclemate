<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class InAppNotification extends Notification
{
    /**
     * @param  string  $title  Short headline shown in the bell and notification list.
     * @param  string  $message  One-line detail for the resident or admin.
     * @param  string  $url  Internal page opened when the notification is read.
     * @param  string|null  $status  Optional status value used for styling.
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public ?string $status = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, string|null>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'status' => $this->status,
        ];
    }
}
