<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PortalEventNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $eventType, // task_assigned | task_status_changed | new_mail | task_due_soon
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $url = null,
        private readonly array $meta = []
    ) {}

    /**
     * Strictly offline database channel — zero external SMTP/mail/push services.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'meta' => $this->meta,
        ];
    }
}
