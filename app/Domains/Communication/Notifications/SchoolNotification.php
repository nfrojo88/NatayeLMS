<?php

namespace App\Domains\Communication\Notifications;

use App\Domains\Tenancy\Models\SchoolMembership;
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

    public const KIND_ATTENDANCE = 'attendance';

    public const KIND_MESSAGE = 'message';

    public const KIND_MEETING = 'meeting';

    public const KIND_TEST = 'test';

    public const KIND_BEHAVIOUR = 'behaviour';

    public const KIND_COVER = 'cover';

    public const KIND_CONSENT = 'consent';

    public const KIND_LIBRARY = 'library';

    public const KIND_CLUB = 'club';

    public const KIND_TRANSPORT = 'transport';

    public const KIND_LEAVE = 'leave';

    public const KIND_VISITOR = 'visitor';

    public const KIND_ROOM = 'room';

    public const KIND_ACADEMY = 'academy';

    public const KIND_FEES = 'fees';

    public const KIND_ADMISSIONS = 'admissions';

    public const KIND_SUMMARY = 'summary';

    /**
     * Kinds a member can turn email off for, with a description.
     */
    public const KINDS = [
        self::KIND_ANNOUNCEMENT => 'Announcements',
        self::KIND_LESSON => 'New lessons',
        self::KIND_ASSIGNMENT => 'New assignments and quizzes',
        self::KIND_RESULT => 'Grades, marks, results and report cards',
        self::KIND_ATTENDANCE => 'Absences',
        self::KIND_MESSAGE => 'Messages',
        self::KIND_MEETING => 'Parent–teacher meetings',
        self::KIND_TEST => 'Tests and exams: new dates and reminders',
        self::KIND_BEHAVIOUR => 'Notes from teachers: praise and concerns',
        self::KIND_COVER => 'Cover lessons you are asked to take',
        self::KIND_CONSENT => 'Permission slips for trips and events',
        self::KIND_LIBRARY => 'Library books that are overdue',
        self::KIND_CLUB => 'Notices from clubs',
        self::KIND_TRANSPORT => 'School bus news, such as a late bus',
        self::KIND_LEAVE => 'Answers to your leave requests',
        self::KIND_VISITOR => 'Visitors who arrive to see you',
        self::KIND_ROOM => 'Room bookings of yours that are cancelled',
        self::KIND_ACADEMY => 'Nataye Academy subscriptions',
        self::KIND_FEES => 'School fees: new fees, receipts and reminders',
        self::KIND_ADMISSIONS => 'New admission applications',
        self::KIND_SUMMARY => 'Weekly summary of each child\'s week',
    ];

    /**
     * Kinds about grades and coursework: guardians get them only when the
     * link allows academic access.
     */
    public const ACADEMIC_KINDS = [self::KIND_ASSIGNMENT, self::KIND_RESULT, self::KIND_TEST];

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

        if ($notifiable->email !== null && $notifiable->isActive() && $notifiable->hasAcceptedInvitation() && $this->wantsEmail($notifiable)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    private function wantsEmail(User $notifiable): bool
    {
        $membership = SchoolMembership::acrossSchools()
            ->where('school_id', $this->schoolId)
            ->where('user_id', $notifiable->id)
            ->first();

        return $membership === null || $membership->wantsEmail($this->kind);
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
        $mail = (new MailMessage)
            ->subject("{$this->schoolName}: {$this->title}")
            ->greeting("Hello {$notifiable->name},");

        // One paragraph per line of the body (the weekly summary has several).
        foreach (explode("\n", Str::limit($this->body, 800)) as $line) {
            $mail->line($line);
        }

        return $mail->action('Open in Nataye LMS', $this->url);
    }
}
