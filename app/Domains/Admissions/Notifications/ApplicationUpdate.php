<?php

namespace App\Domains\Admissions\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An email to a family who gave an address with their application
 * (Decision #119). Families without email check the status page.
 */
class ApplicationUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly string $schoolName,
        public readonly string $subject,
        public readonly array $lines,
        public readonly string $statusUrl,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject("{$this->schoolName}: {$this->subject}")->greeting('Hello,');
        foreach ($this->lines as $line) {
            $message->line($line);
        }

        return $message->action('Check your application', $this->statusUrl)->salutation("— {$this->schoolName}");
    }
}
