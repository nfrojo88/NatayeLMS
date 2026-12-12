<?php

namespace App\Domains\Access\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a person that their school changed something about their sign-in
 * (Decision #76). Sent to the address concerned, so a change nobody asked
 * for is noticed.
 */
class AccountChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public const EMAIL_CHANGED_OLD = 'email_changed_old';

    public const EMAIL_CHANGED_NEW = 'email_changed_new';

    public const TWO_FACTOR_RESET = 'two_factor_reset';

    public function __construct(
        public readonly string $kind,
        public readonly string $schoolName,
        public readonly string $personName,
        public readonly ?string $newEmail = null,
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
        $message = (new MailMessage)->greeting("Hello {$this->personName},");

        $message = match ($this->kind) {
            self::EMAIL_CHANGED_OLD => $message
                ->subject('Your Nataye LMS sign-in email was changed')
                ->line("{$this->schoolName} changed the email you sign in with to {$this->newEmail}.")
                ->line('This address can no longer be used to sign in.'),
            self::EMAIL_CHANGED_NEW => $message
                ->subject('You now sign in to Nataye LMS with this email')
                ->line("{$this->schoolName} changed the email you sign in with to this address.")
                ->action('Sign in', route('login')),
            self::TWO_FACTOR_RESET => $message
                ->subject('Two-step sign-in was turned off on your account')
                ->line("{$this->schoolName} turned off two-step sign-in on your Nataye LMS account, for example because you lost your phone.")
                ->line('Sign in with your password and set it up again under My account.')
                ->action('Sign in', route('login')),
        };

        return $message->line('If you did not ask for this, contact your school straight away.');
    }
}
