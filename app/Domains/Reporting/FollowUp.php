<?php

namespace App\Domains\Reporting;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Students whose recent attendance or missed work needs a word with the
 * family (Decision #89). Staff who oversee attendance or results see the
 * whole school; teachers see the students of their own classes, counted
 * from their own classes only. Nothing is sent: it is a list to act on.
 */
class FollowUp
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * Whether the member sees this list, and how widely: per signal,
     * null (not shown), 'all' (whole school) or 'own' (own classes).
     *
     * @return array{attendance: ?string, work: ?string}
     */
    public function scope(?SchoolMembership $membership = null): array
    {
        $membership ??= $this->currentSchool->membership();

        if ($membership === null) {
            return ['attendance' => null, 'work' => null];
        }

        $attendance = match (true) {
            $membership->hasPermission('attendance.view_all') || $membership->hasPermission('attendance.approve') => 'all',
            $membership->hasPermission('attendance.record') => 'own',
            default => null,
        };

        $work = match (true) {
            $membership->hasPermission('results.approve') => 'all',
            $membership->hasPermission('assignments.manage') => 'own',
            default => null,
        };

        return ['attendance' => $attendance, 'work' => $work];
    }

    public function available(?SchoolMembership $membership = null): bool
    {
        return array_filter($this->scope($membership)) !== [];
    }

    /**
     * The window counted: the last N days, inside the current year.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function window(?AcademicYear $year): ?array
    {
        if ($year === null) {
            return null;
        }

        $school = $this->currentSchool->get();
        $day = fn ($date) => CarbonImmutable::parse($date->toDateString(), $school->tz());
        $today = $school->today();
        $to = $year->end_date !== null && $day($year->end_date)->lt($today) ? $day($year->end_date) : $today;
        $from = $to->subDays(max(1, (int) config('followup.days')) - 1);

        if ($year->start_date !== null && $from->lt($day($year->start_date))) {
            $from = $day($year->start_date);
        }

        return $from->gt($to) ? null : [$from, $to];
    }

    /**
     * @return Collection<int, array{student_id: int, absent_days: int, rate: ?int, late: int, missing: int, reasons: list<string>, weight: int}>
     */
    public function run(?SchoolMembership $membership = null): Collection
    {
        $membership ??= $this->currentSchool->membership();
        $scope = $this->scope($membership);
        $year = AcademicYear::where('is_current', true)->first();
        $window = $this->window($year);

        if ($window === null || array_filter($scope) === []) {
            return collect();
        }

        $own = $this->ownOfferingIds($membership, $year);

        $attendance = $scope['attendance'] === null ? collect()
            : $this->attendance($year, $window, $scope['attendance'] === 'own' ? $own : null);
        $missing = $scope['work'] === null ? collect()
            : $this->missingWork($year, $window, $scope['work'] === 'own' ? $own : null);

        // Only students still in a section of the current year count.
        $students = Enrollment::where('academic_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->whereIn('student_id', $attendance->keys()->merge($missing->keys())->unique())
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active))
            ->pluck('student_id')
            ->unique();

        return $students->map(fn (int $id) => $this->row($id, $attendance->get($id), (int) $missing->get($id, 0)))
            ->filter(fn (array $row) => $row['reasons'] !== [])
            ->sortByDesc('weight')
            ->values();
    }

    /**
     * The same figures for given students, counted from all their section's
     * classes, flagged or not: for a homeroom teacher's section (Decision #93).
     *
     * @param  Collection<int, int>  $studentIds
     * @param  Collection<int, int>  $offeringIds
     * @return Collection<int, array{student_id: int, absent_days: int, rate: ?int, late: int, missing: int, reasons: list<string>, weight: int}>
     */
    public function forStudents(Collection $studentIds, Collection $offeringIds): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();
        $window = $this->window($year);

        if ($window === null || $studentIds->isEmpty()) {
            return collect();
        }

        $attendance = $this->attendance($year, $window, $offeringIds);
        $missing = $this->missingWork($year, $window, $offeringIds);

        return $studentIds->mapWithKeys(fn (int $id) => [$id => $this->row($id, $attendance->get($id), (int) $missing->get($id, 0))]);
    }

    /**
     * Classes a member counts as their own: those they teach, and every
     * class of the sections they are homeroom teacher of.
     *
     * @return Collection<int, int>
     */
    public function ownOfferingIds(SchoolMembership $membership, AcademicYear $year): Collection
    {
        return ClassOffering::where('academic_year_id', $year->id)
            ->where(fn ($q) => $q->where('teacher_membership_id', $membership->id)
                ->orWhereIn('section_id', Section::where('homeroom_membership_id', $membership->id)->where('academic_year_id', $year->id)->select('id')))
            ->pluck('id');
    }

    /**
     * @return array{student_id: int, absent_days: int, rate: ?int, late: int, missing: int, reasons: list<string>, weight: int}
     */
    private function row(int $id, ?object $a, int $work): array
    {
        $c = config('followup');
        $absentDays = (int) ($a->absent_days ?? 0);
        $late = (int) ($a->late ?? 0);
        $counted = (int) ($a->present ?? 0) + $late + (int) ($a->absent ?? 0);
        $rate = $counted > 0 ? (int) floor(((int) ($a->present ?? 0) + $late) * 100 / $counted) : null;

        $reasons = [];
        if ($absentDays >= $c['absent_days']) {
            $reasons[] = 'absent';
        }
        if ($rate !== null && $counted >= $c['min_marks'] && $rate < $c['rate_below']) {
            $reasons[] = 'rate';
        }
        if ($late >= $c['late']) {
            $reasons[] = 'late';
        }
        if ($work >= $c['missing_work']) {
            $reasons[] = 'work';
        }

        return [
            'student_id' => $id,
            'absent_days' => $absentDays,
            'rate' => $rate,
            'late' => $late,
            'missing' => $work,
            'reasons' => $reasons,
            'weight' => count($reasons) * 1000 + $absentDays * 10 + $work,
        ];
    }

    /**
     * Per student: present, late and absent marks, and days with an absence.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $window
     * @param  Collection<int, int>|null  $offeringIds
     * @return Collection<int, object>
     */
    private function attendance(AcademicYear $year, array $window, ?Collection $offeringIds): Collection
    {
        if ($offeringIds !== null && $offeringIds->isEmpty()) {
            return collect();
        }

        return AttendanceRecord::query()
            ->join('attendance_sessions as s', 's.id', '=', 'attendance_records.attendance_session_id')
            ->where('s.academic_year_id', $year->id)
            ->where('s.status', '!=', AttendanceSessionStatus::Draft->value)
            ->whereBetween('s.attendance_date', [$window[0]->toDateString(), $window[1]->toDateString()])
            ->when($offeringIds !== null, fn ($q) => $q->whereIn('s.class_offering_id', $offeringIds))
            ->groupBy('attendance_records.student_id')
            ->select('attendance_records.student_id')
            ->selectRaw("sum(attendance_records.status = 'present') as present")
            ->selectRaw("sum(attendance_records.status = 'late') as late")
            ->selectRaw("sum(attendance_records.status = 'absent') as absent")
            ->selectRaw("count(distinct case when attendance_records.status = 'absent' then s.attendance_date end) as absent_days")
            ->toBase()
            ->get()
            ->keyBy('student_id');
    }

    /**
     * Per student: published assignments due in the window and not handed in.
     * Students who joined the section after the due date are not counted.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $window
     * @param  Collection<int, int>|null  $offeringIds
     * @return Collection<int, int>
     */
    private function missingWork(AcademicYear $year, array $window, ?Collection $offeringIds): Collection
    {
        if ($offeringIds !== null && $offeringIds->isEmpty()) {
            return collect();
        }

        $assignments = Assignment::query()
            ->where('status', AssignmentStatus::Published)
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$window[0]->utc(), min(now()->toImmutable(), $window[1]->endOfDay()->utc())])
            ->whereHas('offering', fn ($q) => $q->where('academic_year_id', $year->id))
            ->when($offeringIds !== null, fn ($q) => $q->whereIn('class_offering_id', $offeringIds))
            ->with(['offering:id,section_id', 'targets:id,assignment_id,student_id'])
            ->get(['id', 'class_offering_id', 'due_at']);

        if ($assignments->isEmpty()) {
            return collect();
        }

        $enrolled = Enrollment::where('academic_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->whereIn('section_id', $assignments->pluck('offering.section_id')->unique())
            ->get(['student_id', 'section_id', 'enrollment_date'])
            ->groupBy('section_id');

        $handedIn = AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('id'))
            ->distinct()
            ->get(['assignment_id', 'student_id'])
            ->groupBy('assignment_id')
            ->map(fn (Collection $rows) => $rows->pluck('student_id')->flip());

        $tz = $this->currentSchool->get()->tz();
        $counts = [];
        foreach ($assignments as $assignment) {
            $dueDay = $assignment->due_at->setTimezone($tz)->toDateString();
            $done = $handedIn->get($assignment->id, collect());
            $section = $enrolled->get($assignment->offering->section_id, collect());
            $targets = $assignment->targets->pluck('student_id');

            $due = $section
                ->filter(fn (Enrollment $e) => $e->enrollment_date === null || $e->enrollment_date->toDateString() <= $dueDay)
                ->pluck('student_id')
                ->when($targets->isNotEmpty(), fn (Collection $ids) => $ids->intersect($targets));

            foreach ($due as $studentId) {
                if (! $done->has($studentId)) {
                    $counts[$studentId] = ($counts[$studentId] ?? 0) + 1;
                }
            }
        }

        return collect($counts);
    }

    /**
     * How many students are on the list, for the dashboard.
     */
    public function count(?SchoolMembership $membership = null): int
    {
        return $this->run($membership)->count();
    }

    public static function reasonLabel(string $reason): string
    {
        return match ($reason) {
            'absent' => __('Often absent'),
            'rate' => __('Low attendance'),
            'late' => __('Often late'),
            'work' => __('Missing work'),
            default => $reason,
        };
    }
}
