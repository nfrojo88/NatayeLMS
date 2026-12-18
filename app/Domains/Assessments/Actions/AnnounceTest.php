<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use Carbon\CarbonInterface;

/**
 * Tells students, and guardians with academic access, about a coming test
 * (Decision #99): when it is scheduled, when its date changes, when it is
 * taken off the schedule, and on the evening before. Online quizzes have
 * their own notice when they open.
 */
class AnnounceTest
{
    public function __construct(
        private readonly NotifyStudents $notify,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public static function applies(Assessment $assessment): bool
    {
        return ! $assessment->isOnline()
            && $assessment->scheduled_at !== null
            && $assessment->scheduled_at->isFuture();
    }

    public function scheduled(Assessment $assessment): void
    {
        if (! self::applies($assessment)) {
            return;
        }

        $this->send($assessment, "{$this->name($assessment)} on {$this->when($assessment->scheduled_at)}",
            "{$assessment->assessment_type->label('en')} on {$this->when($assessment->scheduled_at)}, out of ".(float) $assessment->max_score.'.');
    }

    public function moved(Assessment $assessment, ?CarbonInterface $before): void
    {
        if (! self::applies($assessment) || $assessment->status !== AssessmentStatus::Scheduled) {
            return;
        }

        $was = $before === null ? '' : ' (was '.$this->when($before).')';
        $this->send($assessment, "New date: {$this->name($assessment)}",
            "{$this->name($assessment)} is now on {$this->when($assessment->scheduled_at)}{$was}.");
    }

    public function withdrawn(Assessment $assessment): void
    {
        if (! self::applies($assessment)) {
            return;
        }

        $this->send($assessment, "Postponed: {$this->name($assessment)}",
            "{$this->name($assessment)} will not take place on {$this->when($assessment->scheduled_at)}. The teacher will give a new date.");
    }

    public function remind(Assessment $assessment): void
    {
        $this->send($assessment, "Tomorrow: {$this->name($assessment)}",
            "{$this->name($assessment)} is tomorrow at ".$this->currentSchool->require()->local($assessment->scheduled_at, 'H:i').'.');
        $assessment->forceFill(['reminded_at' => now()])->save();
    }

    private function send(Assessment $assessment, string $title, string $body): void
    {
        $this->notify->handle(
            RecordAttendance::roster($assessment->offering),
            SchoolNotification::KIND_TEST,
            $title,
            $body,
            route('dashboard'),
            includeGuardians: true,
        );
    }

    private function name(Assessment $assessment): string
    {
        return $assessment->offering->subject->name.' '.mb_strtolower($assessment->assessment_type->label('en')).' "'.$assessment->title.'"';
    }

    private function when(CarbonInterface $at): string
    {
        return $this->currentSchool->require()->local($at, 'D, M j \a\t H:i');
    }
}
