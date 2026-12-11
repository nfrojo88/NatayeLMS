<?php

namespace App\Domains\Communication\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * An in-app notification, also emailed to users who have activated their
 * account. Holds plain values only: queue workers run without a current
 * school, so school-owned models must not be serialized into the job.
 */
class SchoolNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const KIND_ANNOUNCEMENT = 'announcement';

    public const KIND_LESSON = 'lesson';

    public const KIND_ASSIGNMENT = 'assignment';

    public const KIND_RESULT = 'result';

    public function __construct(
        public readonly int $schoolId,
        public readonly string $schoolName,
        public readonly string $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        $channels = [SchoolDatabaseChannel::class];

        if ($notifiable->email !== null && $notifiable->isActive() && $notifiable->hasAcceptedInvitation()) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => Str::limit($this->body, 300),
            'url' => $this->url,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->schoolName}: {$this->title}")
            ->greeting("Hello {$notifiable->name},")
            ->line(Str::limit($this->body, 500))
            ->action('Open in Nataye LMS', $this->url);
    }
}
