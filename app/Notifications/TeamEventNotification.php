<?php

namespace App\Notifications;

use App\Models\TeamEvent;
use Illuminate\Notifications\Notification;

class TeamEventNotification extends Notification
{
    public function __construct(private TeamEvent $event, private string $change) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'team_event',
            'title' => $this->change,
            'message' => $this->event->title.' · '.$this->event->starts_at->format('d/m/Y H:i'),
            'event_date' => $this->event->starts_at->toDateString(),
        ];
    }
}
