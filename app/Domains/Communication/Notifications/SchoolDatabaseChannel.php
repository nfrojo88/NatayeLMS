<?php

namespace App\Domains\Communication\Notifications;

use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * Laravel's database channel, also storing the school the notification
 * belongs to (Blueprint §6.9), so each school only shows its own.
 */
class SchoolDatabaseChannel extends DatabaseChannel
{
    /**
     * @return array<string, mixed>
     */
    protected function buildPayload($notifiable, Notification $notification): array
    {
        return parent::buildPayload($notifiable, $notification) + [
            'school_id' => $notification instanceof SchoolNotification ? $notification->schoolId : null,
        ];
    }
}
