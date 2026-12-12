<?php

namespace App\Domains\Academics;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Domains\Timetable\WeekTimetable;
use App\Http\Controllers\Learn\WorkController;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What a person should look at today (Decision #79): a student's classes
 * and work due soon, and a teacher's marking and missing registers.
 */
class Agenda
{
    /** Work due within this many days is "due soon". */
    public const DAYS_AHEAD = 7;

    /** Unsubmitted work past its due date is shown for this many days. */
    public const OVERDUE_DAYS = 14;

    /** Registers are checked for this many days back. */
    public const REGISTER_DAYS = 7;

    public function __construct(private readonly WeekTimetable $timetable) {}

    /**
     * Today's periods for a student, and the holiday if there is one.
     *
     * @return array{noClasses: ?SchoolEvent, periods: Collection<int, TimetableEntry>}
     */
    public function studentToday(School $school, Student $student): array
    {
        $today = $school->today();

        return [
            'noClasses' => SchoolEvent::noClassesOn($today),
            'periods' => $this->timetable->forStudent($student)->where('day_of_week', $today->isoWeekday())->values(),
        ];
    }

    /**
     * Assignments not yet handed in and open quizzes not yet taken, soonest first.
     *
     * @return Collection<int, array{kind: string, id: int, title: string, subject: string, due: ?CarbonImmutable, overdue: bool}>
     */
    public function studentDue(Student $student): Collection
    {
        $now = CarbonImmutable::now();

        $assignments = WorkController::assignmentsFor($student)
            ->where('status', 'published')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$now->subDays(self::OVERDUE_DAYS), $now->addDays(self::DAYS_AHEAD)])
            ->whereDoesntHave('submissions', fn (Builder $q) => $q->where('student_id', $student->id))
            ->with('offering.subject')
            ->get()
            // Late work is shown only where it is still accepted.
            ->filter(fn (Assignment $a) => ! $a->isPastDue() || $a->allow_late)
            ->map(fn (Assignment $a) => [
                'kind' => 'assignment',
                'id' => $a->id,
                'title' => $a->title,
                'subject' => $a->offering->subject->name,
                'due' => $a->due_at->toImmutable(),
                'overdue' => $a->isPastDue(),
            ]);

        $taken = AssessmentAttempt::where('student_id', $student->id)
            ->where('status', '!=', AttemptStatus::InProgress)
            ->pluck('assessment_id');

        $quizzes = WorkController::quizzesFor($student)
            ->whereNotIn('id', $taken)
            ->with('offering.subject')
            ->get()
            ->filter(fn (Assessment $q) => $q->isOpen() && ($q->closes_at === null || $q->closes_at->lte($now->addDays(self::DAYS_AHEAD))))
            ->map(fn (Assessment $q) => [
                'kind' => 'quiz',
                'id' => $q->id,
                'title' => $q->title,
                'subject' => $q->offering->subject->name,
                'due' => $q->closes_at?->toImmutable(),
                'overdue' => false,
            ]);

        return $assignments->concat($quizzes)
            ->sortBy(fn (array $item) => $item['due']?->getTimestamp() ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Live lessons of the student's classes that have not ended (Decision #82).
     *
     * @return Collection<int, LiveLesson>
     */
    public function studentLive(Student $student): Collection
    {
        $sections = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');

        return LiveLesson::upcoming(self::DAYS_AHEAD)
            ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', $sections))
            ->with('offering.subject')
            ->get();
    }

    /**
     * Live lessons a teacher has coming up in their classes.
     *
     * @return Collection<int, LiveLesson>
     */
    public function teacherLive(int $membershipId): Collection
    {
        return LiveLesson::upcoming(self::DAYS_AHEAD)
            ->whereNull('cancelled_at')
            ->whereHas('offering', fn (Builder $q) => $q->where('teacher_membership_id', $membershipId))
            ->with('offering.subject', 'offering.section.grade')
            ->get();
    }

    /**
     * A teacher's to-do list for their classes this year.
     *
     * @return array{toGrade: Collection<int, array{assignment: Assignment, count: int}>, toMark: Collection<int, array{assessment: Assessment, count: int}>, registers: Collection<int, array{date: CarbonImmutable, offering: ClassOffering, draft: bool}>}
     */
    public function teacherTodo(School $school, int $membershipId): array
    {
        $year = AcademicYear::where('is_current', true)->first();
        $offeringIds = $year === null ? collect()
            : ClassOffering::where('academic_year_id', $year->id)->where('teacher_membership_id', $membershipId)->pluck('id');

        if ($offeringIds->isEmpty()) {
            return ['toGrade' => collect(), 'toMark' => collect(), 'registers' => collect()];
        }

        // The latest hand-in of each student, not graded yet.
        $ungraded = AssignmentSubmission::query()
            ->whereHas('assignment', fn (Builder $q) => $q->whereIn('class_offering_id', $offeringIds))
            ->whereDoesntHave('grade')
            ->whereRaw('attempt_number = (select max(s2.attempt_number) from assignment_submissions s2 where s2.assignment_id = assignment_submissions.assignment_id and s2.student_id = assignment_submissions.student_id)')
            ->selectRaw('assignment_id, count(*) as total')
            ->groupBy('assignment_id')
            ->toBase()
            ->pluck('total', 'assignment_id');

        $toGrade = Assignment::whereIn('id', $ungraded->keys())->with('offering.subject', 'offering.section.grade')->orderBy('due_at')->get()
            ->map(fn (Assignment $a) => ['assignment' => $a, 'count' => (int) $ungraded[$a->id]]);

        $unmarked = AssessmentAttempt::where('status', AttemptStatus::Submitted)
            ->whereHas('assessment', fn (Builder $q) => $q->whereIn('class_offering_id', $offeringIds))
            ->selectRaw('assessment_id, count(*) as total')
            ->groupBy('assessment_id')
            ->toBase()
            ->pluck('total', 'assessment_id');

        $toMark = Assessment::whereIn('id', $unmarked->keys())->with('offering.subject', 'offering.section.grade')->orderBy('closes_at')->get()
            ->map(fn (Assessment $a) => ['assessment' => $a, 'count' => (int) $unmarked[$a->id]]);

        return [
            'toGrade' => $toGrade->values(),
            'toMark' => $toMark->values(),
            'registers' => $this->missingRegisters($school, $year, $offeringIds),
        ];
    }

    /**
     * Timetabled classes in the last few school days without a submitted register.
     *
     * @param  Collection<int, int>  $offeringIds
     * @return Collection<int, array{date: CarbonImmutable, offering: ClassOffering, draft: bool}>
     */
    private function missingRegisters(School $school, AcademicYear $year, Collection $offeringIds): Collection
    {
        $today = $school->today();
        $from = $today->subDays(self::REGISTER_DAYS);
        if ($from->lt($year->start_date)) {
            $from = CarbonImmutable::parse($year->start_date);
        }

        $periods = TimetableEntry::whereIn('class_offering_id', $offeringIds)->get()->groupBy('day_of_week');
        $sessions = AttendanceSession::whereIn('class_offering_id', $offeringIds)
            ->whereDate('attendance_date', '>=', $from->toDateString())
            ->whereDate('attendance_date', '<', $today->toDateString())
            ->get()
            ->keyBy(fn (AttendanceSession $s) => $s->class_offering_id.'|'.$s->attendance_date->toDateString());
        $closed = SchoolEvent::whereIn('category', [EventCategory::Holiday->value, EventCategory::Closure->value])
            ->between($from, $today)->get();
        $offerings = ClassOffering::whereIn('id', $offeringIds)->with(['subject', 'section.grade'])->get()->keyBy('id');

        $missing = collect();
        for ($day = $from; $day->lt($today); $day = $day->addDay()) {
            if ($closed->contains(fn (SchoolEvent $e) => $e->covers($day))) {
                continue;
            }

            foreach ($periods->get($day->isoWeekday(), collect())->unique('class_offering_id') as $period) {
                $session = $sessions->get($period->class_offering_id.'|'.$day->toDateString());
                if ($session === null || $session->isDraft()) {
                    $missing->push(['date' => $day, 'offering' => $offerings[$period->class_offering_id], 'draft' => $session !== null]);
                }
            }
        }

        return $missing->sortByDesc(fn (array $m) => $m['date']->getTimestamp())->values();
    }
}
