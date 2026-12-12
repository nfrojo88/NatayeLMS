<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Learning\Enums\LiveLessonMode;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\ValidationException;

/**
 * Schedule or cancel a live lesson and tell the class (Decision #82).
 */
class ScheduleLiveLesson
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    /**
     * @param  array{title: string, starts_at: string, minutes: int|string, mode: string, meeting_url?: ?string, location?: ?string, notes?: ?string}  $data
     */
    public function handle(ClassOffering $offering, array $data): LiveLesson
    {
        $school = $this->currentSchool->require();
        $start = $school->parseLocal($data['starts_at']);
        $minutes = (int) $data['minutes'];
        $mode = LiveLessonMode::from($data['mode']);

        if ($start === null || $start->lt(now()->subMinutes(5))) {
            throw ValidationException::withMessages(['starts_at' => __('Choose a time that has not passed.')]);
        }
        if ($start->gt(now()->addDays(LiveLesson::MAX_DAYS_AHEAD))) {
            throw ValidationException::withMessages(['starts_at' => __('Live lessons can be scheduled at most :days days ahead.', ['days' => LiveLesson::MAX_DAYS_AHEAD])]);
        }
        if ($minutes < LiveLesson::MIN_MINUTES || $minutes > LiveLesson::MAX_MINUTES) {
            throw ValidationException::withMessages(['minutes' => __('A live lesson lasts :min to :max minutes.', ['min' => LiveLesson::MIN_MINUTES, 'max' => LiveLesson::MAX_MINUTES])]);
        }

        $url = trim((string) ($data['meeting_url'] ?? ''));
        if ($mode === LiveLessonMode::Online && ! self::isSafeUrl($url)) {
            throw ValidationException::withMessages(['meeting_url' => __('Give the meeting link, starting with https://.')]);
        }

        $end = $start->addMinutes($minutes);
        $clash = LiveLesson::where('class_offering_id', $offering->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
        if ($clash) {
            throw ValidationException::withMessages(['starts_at' => __('This class already has a live lesson at that time.')]);
        }

        $location = trim((string) ($data['location'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        $lesson = LiveLesson::create([
            'class_offering_id' => $offering->id,
            'title' => trim($data['title']),
            'mode' => $mode,
            'meeting_url' => $mode === LiveLessonMode::Online ? $url : null,
            'location' => $location === '' ? null : $location,
            'notes' => $notes === '' ? null : $notes,
            'starts_at' => $start,
            'ends_at' => $end,
            'created_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        $this->tell($lesson, 'Live lesson: '.$lesson->title, $offering->subject->name.', '.$school->local($start, 'D M j, H:i').' ('.$mode->label().')');

        return $lesson;
    }

    public function cancel(LiveLesson $lesson, ?string $reason): void
    {
        if ($lesson->isCancelled() || $lesson->ends_at->isPast()) {
            throw ValidationException::withMessages(['lesson' => __('This live lesson can no longer be cancelled.')]);
        }

        $reason = trim((string) $reason);
        $lesson->update(['cancelled_at' => now(), 'cancel_reason' => $reason === '' ? null : mb_substr($reason, 0, 255)]);

        $school = $this->currentSchool->require();
        $this->tell($lesson, 'Cancelled: '.$lesson->title, $school->local($lesson->starts_at, 'D M j, H:i').($reason === '' ? '' : '. '.$reason));
    }

    /**
     * Only plain https links are accepted: no other schemes, no credentials.
     */
    public static function isSafeUrl(string $url): bool
    {
        if (mb_strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https' && isset($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    private function tell(LiveLesson $lesson, string $title, string $body): void
    {
        $lesson->loadMissing('offering.subject');
        $students = Enrollment::where('section_id', $lesson->offering->section_id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('student_id');

        $this->notify->handle($students, SchoolNotification::KIND_LESSON, $title, $body, route('dashboard'));
    }
}
