<?php

namespace App\Domains\Reporting;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\TestSchedule;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Grading\YearResults;
use App\Domains\Learning\Models\LessonCheckResult;
use App\Domains\People\Enums\BehaviourKind;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Http\Controllers\Learn\LearnController;
use App\Http\Controllers\Learn\WorkController;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A student's progress report for one term (Decision #122): how they are
 * doing in each subject compared with the class and the previous term,
 * marks over time, attendance, homework, online learning and conduct, with
 * plain advice for the family. Built only from released marks: published
 * assessments, submitted attendance registers and released homework grades.
 */
class StudentProgress
{
    /** Subject averages at or above this are "doing well". */
    public const STRONG = 75;

    /** A drop of this many points from the previous term is flagged. */
    public const FALL = 10;

    /** Attendance below this share of days is flagged. */
    public const ATTENDANCE_WATCH = 90;

    public function __construct(private readonly TestSchedule $tests) {}

    /**
     * @return array<string, mixed>|null null when the student has no current class
     */
    public function build(Student $student, School $school, ?int $termId = null): ?array
    {
        $enrollment = Enrollment::where('student_id', $student->id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['section.grade', 'section.homeroomTeacher.user', 'academicYear'])
            ->first();

        if ($enrollment === null) {
            return null;
        }

        $today = $school->today();
        $terms = Term::where('academic_year_id', $enrollment->academic_year_id)
            ->whereDate('start_date', '<=', $today->toDateString())
            ->orderBy('start_date')
            ->get();

        $term = $terms->firstWhere('id', $termId) ?? $terms->last();
        if ($term === null) {
            return null;
        }
        $previous = $terms->filter(fn (Term $t) => $t->start_date->lt($term->start_date))->last();

        $offerings = ClassOffering::where('section_id', $enrollment->section_id)
            ->where(fn (Builder $q) => $q->whereNull('term_id')->orWhereIn('term_id', $terms->pluck('id')))
            ->with(['subject', 'teacher.user'])
            ->get()
            ->sortBy('subject.name')
            ->values();

        $now = $this->marks($student, $offerings, $term);
        $before = $previous ? $this->marks($student, $offerings, $previous) : collect();
        $homework = $this->homework($student, $term, $school);
        $passMark = YearResults::passMark($school);

        $subjects = $offerings->map(function (ClassOffering $offering) use ($now, $before, $homework, $passMark) {
            $marks = $now->get($offering->id, collect());
            $average = $this->weighted($marks, 'percent');
            $previous = $this->weighted($before->get($offering->id, collect()), 'percent');
            $hw = $homework->get($offering->id, ['set' => 0, 'submitted' => 0, 'late' => 0, 'missing' => 0]);

            return [
                'offering' => $offering,
                'subject' => $offering->subject->name,
                'teacher' => $offering->teacher?->user?->name,
                'average' => $average,
                'classAverage' => $this->weighted($marks, 'classPercent'),
                'previous' => $previous,
                'change' => $average !== null && $previous !== null ? round($average - $previous, 1) : null,
                'status' => $this->status($average, $passMark),
                'marks' => $marks->sortBy('date')->values(),
                'homework' => $hw,
            ];
        })->filter(fn (array $row) => $row['marks']->isNotEmpty() || $row['homework']['set'] > 0)->values();

        $graded = $subjects->filter(fn (array $r) => $r['average'] !== null);
        $overall = $graded->isEmpty() ? null : round($graded->avg('average'), 1);
        $previousOverall = $graded->filter(fn (array $r) => $r['previous'] !== null);

        $report = [
            'student' => $student,
            'enrollment' => $enrollment,
            'terms' => $terms,
            'term' => $term,
            'previousTerm' => $previous,
            'passMark' => $passMark,
            'subjects' => $subjects,
            'overall' => [
                'average' => $overall,
                'classAverage' => $graded->filter(fn (array $r) => $r['classAverage'] !== null)->isEmpty() ? null : round($graded->avg('classAverage'), 1),
                'previous' => $previousOverall->isEmpty() ? null : round($previousOverall->avg('previous'), 1),
                'status' => $this->status($overall, $passMark),
            ],
            'attendance' => $this->attendance($student, $enrollment->academic_year_id, $term, $today),
            'homework' => [
                'set' => $homework->sum('set'),
                'submitted' => $homework->sum('submitted'),
                'late' => $homework->sum('late'),
                'missing' => $homework->sum('missing'),
            ],
            'online' => $this->online($student),
            'behaviour' => $this->behaviour($student, $term),
            'upcoming' => $this->tests->forStudent($student, $school),
        ];

        $report['strengths'] = $graded->filter(fn (array $r) => $r['average'] >= self::STRONG
            || ($r['classAverage'] !== null && $r['average'] >= $r['classAverage'] + 5))
            ->sortByDesc('average')->take(3)->pluck('subject')->values();
        $report['toWorkOn'] = $graded->filter(fn (array $r) => $r['average'] < $passMark
            || ($r['change'] !== null && $r['change'] <= -self::FALL)
            || ($r['classAverage'] !== null && $r['average'] < $r['classAverage'] - 10))
            ->sortBy('average')->take(3)->pluck('subject')->values();
        $report['advice'] = $this->advice($report);

        return $report;
    }

    /**
     * The student's released marks per class in a term, with the class
     * average for each assessment.
     *
     * @param  Collection<int, ClassOffering>  $offerings
     * @return Collection<int, Collection<int, array{title: string, date: ?\DateTimeInterface, percent: float, classPercent: ?float, weight: float, type: string}>>
     */
    private function marks(Student $student, Collection $offerings, Term $term): Collection
    {
        $assessments = Assessment::where('status', AssessmentStatus::Published)
            ->where('term_id', $term->id)
            ->whereIn('class_offering_id', $offerings->pluck('id'))
            ->where('max_score', '>', 0)
            ->get();

        $all = AssessmentMark::whereIn('assessment_id', $assessments->pluck('id'))
            ->where('is_absent', false)
            ->whereNotNull('score')
            ->get(['assessment_id', 'student_id', 'score'])
            ->groupBy('assessment_id');

        return $assessments->map(function (Assessment $a) use ($all, $student) {
            $marks = $all->get($a->id, collect());
            $mine = $marks->firstWhere('student_id', $student->id);
            if ($mine === null) {
                return null;
            }
            $max = (float) $a->max_score;

            return [
                'offering' => $a->class_offering_id,
                'title' => $a->title,
                'type' => $a->assessment_type->label(),
                'date' => $a->scheduled_at ?? $a->created_at,
                'percent' => round((float) $mine->score * 100 / $max, 1),
                'classPercent' => $marks->count() > 1 ? round($marks->avg(fn ($m) => (float) $m->score) * 100 / $max, 1) : null,
                'weight' => max(0.01, (float) $a->weight),
            ];
        })->filter()->groupBy('offering');
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $marks
     */
    private function weighted(Collection $marks, string $key): ?float
    {
        $usable = $marks->filter(fn (array $m) => $m[$key] !== null);
        $weight = $usable->sum('weight');

        return $weight > 0 ? round($usable->sum(fn (array $m) => $m[$key] * $m['weight']) / $weight, 1) : null;
    }

    private function status(?float $average, float $passMark): ?string
    {
        return match (true) {
            $average === null => null,
            $average >= self::STRONG => 'strong',
            $average >= $passMark => 'on_track',
            default => 'support',
        };
    }

    /**
     * Homework due in the term so far, per class.
     *
     * @return Collection<int, array{set: int, submitted: int, late: int, missing: int}>
     */
    private function homework(Student $student, Term $term, School $school): Collection
    {
        $end = $term->end_date->copy()->endOfDay();
        $until = now()->lt($end) ? now() : $end;

        return WorkController::assignmentsFor($student)
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$term->start_date->copy()->startOfDay(), $until])
            ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->get()
            ->groupBy('class_offering_id')
            ->map(fn (Collection $items) => [
                'set' => $items->count(),
                'submitted' => $items->filter(fn (Assignment $a) => $a->submissions->isNotEmpty())->count(),
                'late' => $items->filter(fn (Assignment $a) => $a->submissions->isNotEmpty() && $a->submissions->every(fn ($s) => $s->is_late))->count(),
                'missing' => $items->filter(fn (Assignment $a) => $a->submissions->isEmpty())->count(),
            ]);
    }

    /**
     * @return array{total: int, present: int, late: int, absent: int, excused: int, rate: ?float, months: Collection<int, array{label: string, rate: ?float, absent: int}>}
     */
    private function attendance(Student $student, int $yearId, Term $term, CarbonImmutable $today): array
    {
        $to = $term->end_date->lt($today) ? $term->end_date->toDateString() : $today->toDateString();

        $records = AttendanceRecord::where('student_id', $student->id)
            ->whereHas('session', fn (Builder $q) => $q->where('status', '!=', AttendanceSessionStatus::Draft)
                ->where('academic_year_id', $yearId)
                ->whereBetween('attendance_date', [$term->start_date->toDateString(), $to]))
            ->with('session:id,attendance_date')
            ->get(['id', 'attendance_session_id', 'status']);

        $count = fn (Collection $rs, string $status) => $rs->filter(fn ($r) => $r->status->value === $status)->count();
        $rate = fn (Collection $rs) => $rs->isEmpty() ? null : round(($count($rs, 'present') + $count($rs, 'late')) * 100 / $rs->count(), 1);

        return [
            'total' => $records->count(),
            'present' => $count($records, 'present'),
            'late' => $count($records, 'late'),
            'absent' => $count($records, 'absent'),
            'excused' => $count($records, 'excused'),
            'rate' => $rate($records),
            'months' => $records->groupBy(fn ($r) => $r->session->attendance_date->format('Y-m'))
                ->sortKeys()
                ->map(fn (Collection $rs, string $month) => [
                    'label' => CarbonImmutable::createFromFormat('!Y-m', $month)->translatedFormat('M'),
                    'rate' => $rate($rs),
                    'absent' => $count($rs, 'absent'),
                ])->values(),
        ];
    }

    /**
     * @return array{courses: Collection<int, array<string, mixed>>, lessons: int, completed: int, percent: ?int, checks: int, checkAverage: ?int}
     */
    private function online(Student $student): array
    {
        $courses = LearnController::coursesWithProgress($student);
        $lessons = (int) $courses->sum('total');
        $completed = (int) $courses->sum('completed');
        $checks = LessonCheckResult::where('student_id', $student->id)->get();

        return [
            'courses' => $courses,
            'lessons' => $lessons,
            'completed' => $completed,
            'percent' => $lessons > 0 ? (int) floor($completed * 100 / $lessons) : null,
            'checks' => $checks->count(),
            'checkAverage' => $checks->isEmpty() ? null : (int) round($checks->avg(fn (LessonCheckResult $r) => $r->bestPercent())),
        ];
    }

    /**
     * @return array{praise: int, concern: int}
     */
    private function behaviour(Student $student, Term $term): array
    {
        $notes = BehaviourNote::where('student_id', $student->id)
            ->where('shared_with_family', true)
            ->whereBetween('noted_on', [$term->start_date->toDateString(), $term->end_date->toDateString()])
            ->get(['kind']);

        return [
            'praise' => $notes->where('kind', BehaviourKind::Praise)->count(),
            'concern' => $notes->where('kind', BehaviourKind::Concern)->count(),
        ];
    }

    /**
     * Plain next steps for the family, most important first.
     *
     * @param  array<string, mixed>  $r
     * @return list<array{tone: string, text: string}>
     */
    private function advice(array $r): array
    {
        $name = $r['student']->first_name;
        $advice = [];

        foreach ($r['subjects'] as $s) {
            if ($s['status'] === 'support') {
                $advice[] = ['tone' => 'concern', 'text' => __(':name is below the pass mark in :subject (:average%). Ask :teacher how you can help at home, or book a parent meeting.', [
                    'name' => $name, 'subject' => $s['subject'], 'average' => $s['average'], 'teacher' => $s['teacher'] ?? __('the teacher'),
                ])];
            } elseif ($s['change'] !== null && $s['change'] <= -self::FALL) {
                $advice[] = ['tone' => 'concern', 'text' => __(':subject went down by :points points since last term. A short talk with :name about what changed can help.', [
                    'subject' => $s['subject'], 'points' => abs($s['change']), 'name' => $name,
                ])];
            } elseif ($s['marks']->count() >= 3 && $s['marks']->last()['percent'] <= $s['marks']->first()['percent'] - 15) {
                $advice[] = ['tone' => 'watch', 'text' => __('Marks in :subject have gone down this term (from :first% to :last%). Ask :name which topics feel hard.', [
                    'subject' => $s['subject'], 'first' => $s['marks']->first()['percent'], 'last' => $s['marks']->last()['percent'], 'name' => $name,
                ])];
            } elseif ($s['average'] !== null && $s['classAverage'] !== null && $s['average'] < $s['classAverage'] - 10) {
                $advice[] = ['tone' => 'watch', 'text' => __(':subject is :points points below the class average. A little extra practice at home can help.', [
                    'subject' => $s['subject'], 'points' => round($s['classAverage'] - $s['average'], 1),
                ])];
            }
            if ($s['homework']['missing'] > 0) {
                $advice[] = ['tone' => 'watch', 'text' => trans_choice('{1} :count piece of :subject homework was not handed in.|[2,*] :count pieces of :subject homework were not handed in.', $s['homework']['missing'], [
                    'subject' => $s['subject'],
                ])];
            }
        }

        $attendance = $r['attendance'];
        if ($attendance['rate'] !== null && $attendance['rate'] < self::ATTENDANCE_WATCH) {
            $advice[] = ['tone' => 'concern', 'text' => __(':name was in class :rate% of the time this term. Every lesson missed is learning to catch up.', ['name' => $name, 'rate' => $attendance['rate']])];
        }

        $online = $r['online'];
        $next = $online['courses']->first(fn (array $c) => $c['next'] !== null && $c['percent'] < 100);
        if ($next !== null) {
            $advice[] = ['tone' => 'info', 'text' => __(':name has finished :percent% of the online course :course. Next lesson: :lesson.', [
                'name' => $name, 'percent' => $next['percent'], 'course' => $next['course']->title, 'lesson' => $next['next']->title,
            ])];
        }

        if ($r['upcoming']->isNotEmpty()) {
            $first = $r['upcoming']->first();
            $advice[] = ['tone' => 'info', 'text' => trans_choice('{1} :count test coming up, the first in :subject. Help :name plan some revision time.|[2,*] :count tests coming up, the first in :subject. Help :name plan some revision time.', $r['upcoming']->count(), [
                'subject' => $first->offering->subject->name, 'name' => $name,
            ])];
        }

        foreach ($r['strengths'] as $subject) {
            $advice[] = ['tone' => 'good', 'text' => __(':name is doing well in :subject. Tell them you noticed.', ['name' => $name, 'subject' => $subject])];
        }

        if ($advice === [] && $r['overall']['average'] !== null) {
            $advice[] = ['tone' => 'good', 'text' => __(':name is on track this term. Keep asking about what they learn each day.', ['name' => $name])];
        }

        return $advice;
    }
}
