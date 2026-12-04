<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WfhNotification extends Notification
{
    use Queueable;

    public function __construct(public array $notificationData)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'   => $this->notificationData['title'] ?? 'Work From Home',
            'message' => $this->notificationData['message'] ?? '',
            'url'     => $this->notificationData['url'] ?? '',
        ];
    }
}
