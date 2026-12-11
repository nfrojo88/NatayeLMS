<?php

namespace App\Domains\Reporting;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\GradingScale;
use App\Domains\Grading\Models\StudentSubjectResult;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * School reports (Blueprint §5.3 K). Every query goes through the same
 * tenant scope as the normal screens; the audit log, which is not
 * tenant-scoped, is filtered by school explicitly.
 */
class Reports
{
    /**
     * key => [title, description, filters, permission]
     */
    public const DEFINITIONS = [
        'enrollment' => ['Enrollment', 'Students per section, by gender, with leavers this year.', [], 'reports.view'],
        'attendance' => ['Attendance summary', 'Present, late, absent and excused marks per class for a period.', ['from', 'to', 'section'], 'reports.view'],
        'absence' => ['Students with low attendance', 'Students whose attendance rate is below a threshold.', ['from', 'to', 'section', 'threshold'], 'reports.view'],
        'assignments' => ['Assignment completion', 'Submitted, late and missing work per class for assignments due in a period.', ['from', 'to', 'section'], 'reports.view'],
        'grades' => ['Grade distribution', 'Term results per class: average and number of students in each grade.', ['term', 'section'], 'reports.view'],
        'subjects' => ['Subject performance', 'Average, highest and lowest term result per subject.', ['term'], 'reports.view'],
        'student' => ['Student progress', 'One student\'s results by term, attendance and assignment completion.', ['student'], 'reports.view'],
        'audit' => ['Audit log', 'Recorded changes to sensitive data: who, what and when.', ['from', 'to', 'action'], 'school.audit.view'],
    ];

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function run(string $key, array $filters): ReportTable
    {
        return match ($key) {
            'enrollment' => $this->enrollment(),
            'attendance' => $this->attendance($filters),
            'absence' => $this->absence($filters),
            'assignments' => $this->assignments($filters),
            'grades' => $this->grades($filters),
            'subjects' => $this->subjects($filters),
            'student' => $this->student($filters),
            'audit' => $this->audit($filters),
        };
    }

    public function currentYear(): ?AcademicYear
    {
        return AcademicYear::where('is_current', true)->first();
    }

    /**
     * Default period: the current term so far, else the current year so far.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function defaultPeriod(): array
    {
        $today = $this->currentSchool->require()->today();
        $year = $this->currentYear();
        $term = $year === null ? null : Term::where('academic_year_id', $year->id)
            ->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->first();

        $start = $term?->start_date ?? $year?->start_date ?? $today->subMonth();

        return [CarbonImmutable::parse($start)->startOfDay(), $today];
    }

    private function enrollment(): ReportTable
    {
        $year = $this->currentYear();
        $sections = $this->sections($year);
        $active = Enrollment::whereIn('section_id', $sections->pluck('id'))->where('status', EnrollmentStatus::Active)
            ->with('student:id,gender')->get()->groupBy('section_id');
        $left = Enrollment::whereIn('section_id', $sections->pluck('id'))
            ->whereIn('status', [EnrollmentStatus::Transferred, EnrollmentStatus::Withdrawn])
            ->toBase()->selectRaw('section_id, count(*) as total')->groupBy('section_id')->pluck('total', 'section_id');

        $rows = [];
        $totals = [0, 0, 0, 0, 0];
        foreach ($sections as $section) {
            $students = $active->get($section->id, collect());
            $gender = fn (string $letter) => $students->filter(fn ($e) => str_starts_with(strtolower((string) $e->student?->gender), $letter))->count();
            $female = $gender('f');
            $male = $gender('m');
            $row = [$students->count(), $female, $male, $students->count() - $female - $male, (int) ($left[$section->id] ?? 0)];
            $rows[] = [$section->label(), $section->capacity, ...$row];
            foreach ($row as $i => $value) {
                $totals[$i] += $value;
            }
        }

        return new ReportTable(
            'Enrollment',
            $year?->name ?? 'No current academic year',
            ['Section', 'Capacity', 'Active students', 'Female', 'Male', 'Not recorded', 'Left this year'],
            $rows,
            ['Total', null, ...$totals],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function attendance(array $filters): ReportTable
    {
        [$from, $to] = $this->period($filters);
        $offerings = $this->offerings($filters);

        $counts = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereIn('attendance_sessions.class_offering_id', $offerings->pluck('id'))
            ->where('attendance_sessions.status', '!=', AttendanceSessionStatus::Draft->value)
            ->whereBetween('attendance_sessions.attendance_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw('attendance_sessions.class_offering_id as offering_id, attendance_records.status, count(*) as total')
            ->groupBy('attendance_sessions.class_offering_id', 'attendance_records.status')
            ->get()
            ->groupBy('offering_id');

        $registers = AttendanceSession::whereIn('class_offering_id', $offerings->pluck('id'))
            ->where('status', '!=', AttendanceSessionStatus::Draft)
            ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw('class_offering_id, count(*) as total')
            ->groupBy('class_offering_id')
            ->pluck('total', 'class_offering_id');

        $rows = [];
        $sum = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
        foreach ($offerings as $offering) {
            $byStatus = $counts->get($offering->id, collect())->keyBy('status');
            if ($byStatus->isEmpty()) {
                continue;
            }
            $values = collect($sum)->map(fn ($v, $status) => (int) ($byStatus[$status]->total ?? 0));
            foreach ($values as $status => $value) {
                $sum[$status] += $value;
            }
            $rows[] = [$offering->label(), (int) ($registers[$offering->id] ?? 0), ...$values->values()->all(), $this->rate($values->all())];
        }

        return new ReportTable(
            'Attendance summary',
            $this->periodLabel($from, $to).$this->sectionLabel($filters),
            ['Class', 'Registers', 'Present', 'Late', 'Absent', 'Excused', 'Attendance rate'],
            $rows,
            ['Total', (int) $registers->sum(), ...array_values($sum), $this->rate($sum)],
            ['Only submitted and approved registers are counted. Attendance rate = (present + late) ÷ all marks.'],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function absence(array $filters): ReportTable
    {
        [$from, $to] = $this->period($filters);
        $threshold = (float) ($filters['threshold'] ?? 90);
        $offerings = $this->offerings($filters);

        $byStudent = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
            ->whereIn('attendance_sessions.class_offering_id', $offerings->pluck('id'))
            ->where('attendance_sessions.status', '!=', AttendanceSessionStatus::Draft->value)
            ->whereBetween('attendance_sessions.attendance_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw('attendance_records.student_id, attendance_records.status, count(*) as total')
            ->groupBy('attendance_records.student_id', 'attendance_records.status')
            ->get()
            ->groupBy('student_id');

        $students = Student::whereIn('id', $byStudent->keys())->with(['activeEnrollment.section.grade'])->get()->keyBy('id');

        $rows = $byStudent->map(function (Collection $statuses, $studentId) use ($students) {
            $values = collect(['present', 'late', 'absent', 'excused'])->mapWithKeys(fn ($s) => [$s => (int) ($statuses->firstWhere('status', $s)->total ?? 0)])->all();
            $student = $students->get($studentId);

            return [
                'rate' => $this->rateValue($values),
                'row' => [$student?->fullName(), $student?->admission_number, $student?->activeEnrollment?->section?->label(), array_sum($values), $values['absent'], $values['late'], $this->rate($values)],
            ];
        })->filter(fn ($r) => $r['rate'] !== null && $r['rate'] < $threshold)->sortBy('rate')->pluck('row')->values()->all();

        return new ReportTable(
            'Students with low attendance',
            $this->periodLabel($from, $to).$this->sectionLabel($filters)." · below {$threshold}%",
            ['Student', 'Admission no.', 'Section', 'Marks', 'Absent', 'Late', 'Attendance rate'],
            $rows,
            null,
            ['Lowest attendance first. Late counts as attended.'],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function assignments(array $filters): ReportTable
    {
        [$from, $to] = $this->period($filters);
        $offerings = $this->offerings($filters)->keyBy('id');

        $assignments = Assignment::whereIn('class_offering_id', $offerings->keys())
            ->whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
            ->whereBetween('due_at', [$from->startOfDay()->utc(), $to->endOfDay()->utc()])
            ->with(['offering', 'targets'])
            ->get();

        $submissions = AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('id'))
            ->with('grade')
            ->get()
            ->groupBy('assignment_id');

        $rows = [];
        $sum = [0, 0, 0, 0, 0, 0];
        foreach ($assignments->groupBy('class_offering_id') as $offeringId => $items) {
            $row = [0, 0, 0, 0, 0, 0];
            foreach ($items as $assignment) {
                $expected = $assignment->studentIds()->unique();
                // The latest attempt of each student counts.
                $latest = $submissions->get($assignment->id, collect())->sortByDesc('attempt_number')->unique('student_id')
                    ->whereIn('student_id', $expected);
                $row[0]++;
                $row[1] += $expected->count();
                $row[2] += $latest->where('is_late', false)->count();
                $row[3] += $latest->where('is_late', true)->count();
                $row[4] += $assignment->isPastDue() ? $expected->count() - $latest->count() : 0;
                $row[5] += $latest->filter(fn ($s) => $s->grade !== null)->count();
            }
            foreach ($row as $i => $v) {
                $sum[$i] += $v;
            }
            $rows[] = [$offerings[$offeringId]->label(), ...$row, $this->percent($row[2] + $row[3], $row[1])];
        }

        return new ReportTable(
            'Assignment completion',
            'Due '.$this->periodLabel($from, $to).$this->sectionLabel($filters),
            ['Class', 'Assignments', 'Expected', 'On time', 'Late', 'Missing', 'Graded', 'Submitted'],
            $rows,
            ['Total', ...$sum, $this->percent($sum[2] + $sum[3], $sum[1])],
            ['Missing counts only assignments whose due date has passed.'],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function grades(array $filters): ReportTable
    {
        $term = $this->term($filters);
        $offerings = $this->offerings($filters)->keyBy('id');
        $labels = GradingScale::default()?->bands->sortByDesc('min_percent')->pluck('label')->values() ?? collect();

        $results = $term === null ? collect() : StudentSubjectResult::where('term_id', $term->id)
            ->whereIn('class_offering_id', $offerings->keys())->get()->groupBy('class_offering_id');

        $rows = [];
        foreach ($results as $offeringId => $items) {
            $statuses = $items->pluck('status')->unique();
            $rows[] = [
                $offerings[$offeringId]->label(),
                $statuses->count() === 1 ? $statuses->first()->label() : 'Mixed',
                $items->count(),
                round((float) $items->avg('percentage'), 1),
                ...$labels->map(fn ($label) => $items->where('grade_label', $label)->count())->all(),
            ];
        }

        $all = $results->flatten();

        return new ReportTable(
            'Grade distribution',
            ($term?->name ?? 'No term').$this->sectionLabel($filters),
            ['Class', 'Results', 'Students', 'Average %', ...$labels->all()],
            $rows,
            $all->isEmpty() ? null : ['All classes', null, $all->count(), round((float) $all->avg('percentage'), 1), ...$labels->map(fn ($l) => $all->where('grade_label', $l)->count())->all()],
            ['Includes draft results; the Results column shows how far each class is in the approval workflow.'],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function subjects(array $filters): ReportTable
    {
        $term = $this->term($filters);
        $results = $term === null ? collect() : StudentSubjectResult::where('term_id', $term->id)
            ->whereIn('status', [ResultStatus::Approved, ResultStatus::Published])
            ->with('offering.subject')->get();

        $rows = $results->groupBy('offering.subject_id')->map(fn (Collection $items) => [
            $items->first()->offering->subject->name,
            $items->pluck('class_offering_id')->unique()->count(),
            $items->count(),
            round((float) $items->avg('percentage'), 1),
            round((float) $items->max('percentage'), 1),
            round((float) $items->min('percentage'), 1),
        ])->sortBy(0)->values()->all();

        return new ReportTable(
            'Subject performance',
            $term?->name ?? 'No term',
            ['Subject', 'Classes', 'Students', 'Average %', 'Highest %', 'Lowest %'],
            $rows,
            null,
            ['Approved and published results only.'],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function student(array $filters): ReportTable
    {
        $student = isset($filters['student_id']) ? Student::find($filters['student_id']) : null;

        if ($student === null) {
            return new ReportTable('Student progress', 'Choose a student', ['Term', 'Subject', 'Score %', 'Grade', 'Status'], []);
        }

        $results = StudentSubjectResult::where('student_id', $student->id)->with(['term', 'offering.subject'])->get()
            ->sortBy([['term.start_date', 'asc'], ['offering.subject.name', 'asc']]);

        $attendance = AttendanceRecord::where('student_id', $student->id)
            ->whereHas('session', fn (Builder $q) => $q->where('status', '!=', AttendanceSessionStatus::Draft))
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();

        $due = Assignment::whereIn('status', [AssignmentStatus::Published, AssignmentStatus::Closed])
            ->where('due_at', '<', now())
            ->whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', $student->enrollments()->pluck('section_id')))
            ->with('targets')
            ->get()
            ->filter(fn (Assignment $a) => $a->targets->isEmpty() || $a->targets->contains('student_id', $student->id));
        $submitted = AssignmentSubmission::where('student_id', $student->id)->whereIn('assignment_id', $due->pluck('id'))->distinct()->count('assignment_id');

        return new ReportTable(
            'Student progress',
            $student->fullName().' · '.$student->admission_number,
            ['Term', 'Subject', 'Score %', 'Grade', 'Status'],
            $results->map(fn (StudentSubjectResult $r) => [$r->term->name, $r->offering->subject->name, (float) $r->percentage, $r->grade_label, $r->status->label()])->values()->all(),
            null,
            [
                'Attendance (all years): '.($this->rate($attendance) ?? 'no records').' · absent '.($attendance['absent'] ?? 0).', late '.($attendance['late'] ?? 0).'.',
                "Assignments past their due date: {$submitted} of {$due->count()} submitted.",
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function audit(array $filters): ReportTable
    {
        [$from, $to] = $this->period($filters);
        $tz = $this->currentSchool->require()->tz();

        $logs = AuditLog::where('school_id', $this->currentSchool->require()->id)
            ->whereBetween('created_at', [$from->shiftTimezone($tz)->startOfDay()->utc(), $to->shiftTimezone($tz)->endOfDay()->utc()])
            ->when(filled($filters['action'] ?? null), fn ($q) => $q->where('action', 'like', '%'.addcslashes((string) $filters['action'], '%_\\').'%'))
            ->with('actor:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(1000)
            ->get();

        return new ReportTable(
            'Audit log',
            $this->periodLabel($from, $to),
            ['Time', 'User', 'Action', 'Record', 'Changed fields'],
            $logs->map(fn (AuditLog $log) => [
                $log->created_at->setTimezone($tz)->format('Y-m-d H:i'),
                $log->actor?->name ?? 'System',
                $log->action,
                class_basename($log->entity_type).($log->entity_id ? " #{$log->entity_id}" : ''),
                implode(', ', array_keys($log->new_values_json ?? $log->old_values_json ?? [])),
            ])->all(),
            null,
            $logs->count() === 1000 ? ['Showing the latest 1,000 entries; narrow the dates to see more.'] : [],
        );
    }

    /**
     * @return Collection<int, Section>
     */
    public function sections(?AcademicYear $year = null): Collection
    {
        $year ??= $this->currentYear();

        return $year === null ? collect() : Section::where('academic_year_id', $year->id)->with('grade')->get()
            ->sortBy(fn (Section $s) => [$s->grade->sequence ?? 0, $s->name])->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, ClassOffering>
     */
    private function offerings(array $filters): Collection
    {
        $year = $this->currentYear();

        return $year === null ? collect() : ClassOffering::where('academic_year_id', $year->id)
            ->when(filled($filters['section_id'] ?? null), fn (Builder $q) => $q->where('section_id', $filters['section_id']))
            ->with(['subject', 'section.grade'])
            ->get()
            ->sortBy(fn (ClassOffering $o) => [$o->section->grade->sequence ?? 0, $o->section->name, $o->subject->name])
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function term(array $filters): ?Term
    {
        if (filled($filters['term_id'] ?? null)) {
            return Term::find($filters['term_id']);
        }

        [, $today] = $this->defaultPeriod();
        $year = $this->currentYear();

        return $year === null ? null : (Term::where('academic_year_id', $year->id)->whereDate('start_date', '<=', $today)->orderByDesc('start_date')->first()
            ?? Term::where('academic_year_id', $year->id)->orderBy('start_date')->first());
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function period(array $filters): array
    {
        [$defaultFrom, $defaultTo] = $this->defaultPeriod();
        $from = filled($filters['from'] ?? null) ? CarbonImmutable::parse($filters['from']) : $defaultFrom;
        $to = filled($filters['to'] ?? null) ? CarbonImmutable::parse($filters['to']) : $defaultTo;

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }

    private function periodLabel(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return $from->format('M j, Y').' – '.$to->format('M j, Y');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function sectionLabel(array $filters): string
    {
        $section = filled($filters['section_id'] ?? null) ? Section::with('grade')->find($filters['section_id']) : null;

        return $section ? ' · '.$section->label() : '';
    }

    /**
     * @param  array<string, int|string>  $counts
     */
    private function rateValue(array $counts): ?float
    {
        $total = array_sum(array_map('intval', $counts));

        return $total === 0 ? null : round(((int) ($counts['present'] ?? 0) + (int) ($counts['late'] ?? 0)) / $total * 100, 1);
    }

    /**
     * @param  array<string, int|string>  $counts
     */
    private function rate(array $counts): ?string
    {
        $value = $this->rateValue($counts);

        return $value === null ? null : $value.'%';
    }

    private function percent(int $part, int $whole): ?string
    {
        return $whole === 0 ? null : round($part / $whole * 100, 1).'%';
    }
}
