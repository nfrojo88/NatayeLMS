<?php

namespace App\Domains\ParentPortal;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentGrade;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Learning\Models\LessonCheckResult;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\ParentPortal\Models\WeeklySummarySend;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Models\School;
use App\Http\Controllers\Learn\WorkController;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * A child's week for their family (Decision #123): attendance, marks and
 * homework grades released that week, homework that was due, online
 * lessons finished, teacher notes shared, and what is coming next week.
 * Grades and coursework appear only for guardians with academic access.
 * Sent once a week on the school's chosen day; also a page any week.
 */
class WeeklySummary
{
    /** Local hour from which the summary goes out on the chosen day. */
    public const SEND_FROM_HOUR = 16;

    public static function weekStart(CarbonImmutable $day): CarbonImmutable
    {
        return $day->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Student $student, School $school, CarbonImmutable $weekStart, bool $academic): array
    {
        $tz = $school->tz();
        $from = CarbonImmutable::parse($weekStart->toDateString(), $tz)->startOfDay();
        $to = $from->addDays(7);
        $fromUtc = $from->utc();
        $toUtc = $to->utc();
        $lastDay = $from->addDays(6)->toDateString();

        $records = AttendanceRecord::where('student_id', $student->id)
            ->whereHas('session', fn (Builder $q) => $q->where('status', '!=', AttendanceSessionStatus::Draft)
                ->whereBetween('attendance_date', [$from->toDateString(), $lastDay]))
            ->with('session.offering.subject')
            ->get()
            ->sortBy('session.attendance_date');
        $days = $records->groupBy(fn ($r) => $r->session->attendance_date->toDateString());

        $summary = [
            'weekStart' => $from,
            'weekEnd' => $from->addDays(6),
            'academic' => $academic,
            'attendance' => [
                'days' => $days->count(),
                'absentDays' => $days->filter(fn (Collection $rs) => $rs->every(fn ($r) => $r->status->value === 'absent'))->keys()->values(),
                'absences' => $records->filter(fn ($r) => $r->status->value === 'absent')->values(),
                'late' => $records->filter(fn ($r) => $r->status->value === 'late')->count(),
                'excused' => $records->filter(fn ($r) => $r->status->value === 'excused')->count(),
            ],
            'notes' => BehaviourNote::sharedFor($student)->whereBetween('noted_on', [$from->toDateString(), $lastDay])->get(),
        ];

        if ($academic) {
            $sections = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');

            $summary['marks'] = AssessmentMark::where('student_id', $student->id)
                ->whereHas('assessment', fn (Builder $q) => $q->where('status', AssessmentStatus::Published)->whereBetween('published_at', [$fromUtc, $toUtc]))
                ->with('assessment.offering.subject')
                ->get()
                ->sortBy('assessment.published_at')
                ->values();

            $summary['grades'] = AssignmentGrade::whereBetween('released_at', [$fromUtc, $toUtc])
                ->whereHas('submission', fn (Builder $q) => $q->where('student_id', $student->id))
                ->with('submission.assignment.offering.subject')
                ->get();

            $due = WorkController::assignmentsFor($student)
                ->whereBetween('due_at', [$fromUtc, $toUtc->lt(now()) ? $toUtc : now()])
                ->with(['offering.subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
                ->orderBy('due_at')
                ->get();
            $summary['homework'] = [
                'due' => $due,
                'handedIn' => $due->filter(fn (Assignment $a) => $a->submissions->isNotEmpty())->count(),
                'late' => $due->filter(fn (Assignment $a) => $a->submissions->isNotEmpty() && $a->submissions->every(fn ($s) => $s->is_late))->count(),
                'missing' => $due->filter(fn (Assignment $a) => $a->submissions->isEmpty())->values(),
            ];

            $summary['lessons'] = LessonProgress::where('student_id', $student->id)->whereBetween('completed_at', [$fromUtc, $toUtc])->count();
            $summary['checks'] = LessonCheckResult::where('student_id', $student->id)->whereBetween('last_taken_at', [$fromUtc, $toUtc])->count();

            $nextFrom = $toUtc;
            $nextTo = $to->addDays(7)->utc();
            $summary['nextTests'] = Assessment::whereIn('status', [AssessmentStatus::Scheduled])
                ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', $sections))
                ->whereBetween('scheduled_at', [$nextFrom, $nextTo])
                ->with('offering.subject')
                ->orderBy('scheduled_at')
                ->get();
            $summary['nextHomework'] = WorkController::assignmentsFor($student)
                ->whereBetween('due_at', [$nextFrom, $nextTo])
                ->with('offering.subject')
                ->orderBy('due_at')
                ->get();
        }

        $summary['empty'] = $summary['attendance']['days'] === 0 && $summary['notes']->isEmpty()
            && (! $academic || ($summary['marks']->isEmpty() && $summary['grades']->isEmpty() && $summary['homework']['due']->isEmpty()
                && $summary['lessons'] === 0 && $summary['nextTests']->isEmpty()));

        return $summary;
    }

    /**
     * The short text for the notification and email: one line per topic.
     *
     * @param  array<string, mixed>  $s
     * @return list<string>
     */
    public static function lines(array $s): array
    {
        $att = $s['attendance'];
        $lines = [];

        if ($att['days'] > 0) {
            $lines[] = match (true) {
                $att['absentDays']->isNotEmpty() => 'Absent '.self::plural($att['absentDays']->count(), 'day').' ('.$att['absentDays']->map(fn ($d) => CarbonImmutable::parse($d)->format('D'))->join(', ').').',
                $att['absences']->isNotEmpty() => 'Missed '.self::plural($att['absences']->count(), 'lesson').'.',
                default => 'In class every day.',
            }.($att['late'] > 0 ? ' Late '.self::plural($att['late'], 'time').'.' : '');
        }

        if ($s['academic']) {
            if ($s['marks']->isNotEmpty()) {
                $lines[] = self::plural($s['marks']->count(), 'new mark').': '.$s['marks']->map(fn (AssessmentMark $m) => $m->assessment->offering->subject->name.' '.($m->is_absent ? 'absent' : self::percent($m->score, $m->assessment->max_score)))->join(', ').'.';
            }
            $hw = $s['homework'];
            if ($hw['due']->isNotEmpty()) {
                $lines[] = "Homework: {$hw['handedIn']} of {$hw['due']->count()} handed in".($hw['missing']->isNotEmpty() ? ', '.$hw['missing']->count().' missing' : '').'.';
            }
            if ($s['lessons'] > 0) {
                $lines[] = 'Finished '.self::plural($s['lessons'], 'online lesson').'.';
            }
            if ($s['nextTests']->isNotEmpty()) {
                $lines[] = 'Next week: '.$s['nextTests']->map(fn (Assessment $a) => $a->offering->subject->name.' '.strtolower($a->assessment_type->label()))->join(', ').'.';
            }
        }

        $praise = $s['notes']->filter(fn ($n) => $n->kind->value === 'praise')->count();
        $concern = $s['notes']->count() - $praise;
        if ($s['notes']->isNotEmpty()) {
            $lines[] = 'Notes from teachers: '.collect([$praise ? self::plural($praise, 'praise', 'praise') : null, $concern ? self::plural($concern, 'concern') : null])->filter()->join(', ').'.';
        }

        return $lines;
    }

    /**
     * Send this week's summary to every family that has not had it yet.
     *
     * @return int summaries sent (one per child)
     */
    public function send(School $school, CarbonImmutable $weekStart): int
    {
        $sent = 0;
        $already = WeeklySummarySend::where('week_start', $weekStart->toDateString())->pluck('student_id');

        StudentGuardian::whereNotNull('verified_at')
            ->where('can_receive_notifications', true)
            ->whereNotIn('student_id', $already)
            ->whereHas('guardian', fn (Builder $q) => $q->whereNotNull('user_id'))
            ->whereHas('student', fn (Builder $q) => $q->where('status', 'active'))
            ->with(['guardian', 'student'])
            ->get()
            ->groupBy('student_id')
            ->each(function (Collection $links) use ($school, $weekStart, &$sent) {
                $student = $links->first()->student;
                $recipients = 0;

                foreach ($links->groupBy(fn (StudentGuardian $l) => $l->can_view_academic ? 'academic' : 'basic') as $access => $group) {
                    $summary = $this->build($student, $school, $weekStart, $access === 'academic');
                    if ($summary['empty']) {
                        continue;
                    }
                    $users = User::whereIn('id', $group->pluck('guardian.user_id')->unique())->get();
                    Notification::send($users, new SchoolNotification(
                        $school->id,
                        $school->name,
                        SchoolNotification::KIND_SUMMARY,
                        "{$student->first_name}'s week",
                        implode("\n", self::lines($summary)) ?: 'A quiet week.',
                        route('family.week', ['student' => $student->id, 'start' => $weekStart->toDateString()]),
                    ));
                    $recipients += $users->count();
                }

                WeeklySummarySend::create([
                    'student_id' => $student->id,
                    'week_start' => $weekStart->toDateString(),
                    'recipients' => $recipients,
                    'sent_at' => now(),
                ]);
                if ($recipients > 0) {
                    $sent++;
                }
            });

        return $sent;
    }

    private static function plural(int $count, string $word, ?string $plural = null): string
    {
        return $count.' '.($count === 1 ? $word : ($plural ?? $word.'s'));
    }

    private static function percent(mixed $score, mixed $max): string
    {
        return (float) $max > 0 ? round((float) $score * 100 / (float) $max).'%' : (string) (float) $score;
    }
}
