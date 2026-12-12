<?php

namespace App\Domains\Access\Notifications;

use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class SchoolInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public const LINK_VALID_DAYS = 7;

    public function __construct(public readonly School $school)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("You've been invited to {$this->school->name} on Nataye LMS")
            ->greeting("Hello {$notifiable->name},")
            ->line("You've been added to {$this->school->name} on Nataye LMS.");

        if ($notifiable->hasAcceptedInvitation()) {
            return $message
                ->line('Sign in with your existing account to get started.')
                ->action('Sign in', route('login'));
        }

        return $message
            ->line('Choose a password to activate your account.')
            ->action('Accept invitation', self::acceptUrl($notifiable))
            ->line('This link expires in '.self::LINK_VALID_DAYS.' days.');
    }

    public static function acceptUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'invitations.show',
            now()->addDays(self::LINK_VALID_DAYS),
            ['user' => $user->id, 'for' => self::addressCheck($user)],
        );
    }

    /**
     * Ties a link to the address it was sent to: after the school corrects
     * a mistyped email, links sent to the old address stop working.
     */
    public static function addressCheck(User $user): string
    {
        return substr(hash_hmac('sha256', 'invitation|'.mb_strtolower($user->email), (string) config('app.key')), 0, 20);
    }

    public static function linkMatches(User $user, mixed $check): bool
    {
        return is_string($check) && hash_equals(self::addressCheck($user), $check);
    }
}
