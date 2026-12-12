<?php

namespace App\Domains\Timetable;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Models\TimetableEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A week's timetable for a student's section or a teacher's classes, with
 * this week's dates and the days without classes (Decision #77).
 */
class WeekTimetable
{
    /**
     * Periods of the student's current section.
     *
     * @return Collection<int, TimetableEntry>
     */
    public function forStudent(Student $student): Collection
    {
        $enrollment = $student->enrollments()->where('status', EnrollmentStatus::Active)->latest('enrollment_date')->first();

        if ($enrollment?->section_id === null) {
            return collect();
        }

        return TimetableEntry::where('section_id', $enrollment->section_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->with(['subject', 'teacher.user'])
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Periods a staff member teaches this year.
     *
     * @return Collection<int, TimetableEntry>
     */
    public function forTeacher(int $membershipId, ?int $academicYearId): Collection
    {
        if ($academicYearId === null) {
            return collect();
        }

        return TimetableEntry::where('teacher_membership_id', $membershipId)
            ->where('academic_year_id', $academicYearId)
            ->with(['subject', 'section.grade'])
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * The days of the current week (Monday first; the next one at the weekend), each with its periods and
     * the holiday or closure on it.
     *
     * @param  Collection<int, TimetableEntry>  $entries
     * @return list<array{day: int, name: string, date: CarbonImmutable, today: bool, noClasses: ?SchoolEvent, periods: Collection<int, TimetableEntry>}>
     */
    public function week(School $school, Collection $entries): array
    {
        $today = $school->today();
        $byDay = $entries->groupBy('day_of_week');
        // On a weekend without weekend periods, show the coming week.
        $monday = $today->isoWeekday() >= 6 && ! $byDay->has($today->isoWeekday())
            ? $today->next(CarbonImmutable::MONDAY)
            : $today->startOfWeek(CarbonImmutable::MONDAY);
        $closed = SchoolEvent::whereIn('category', [EventCategory::Holiday->value, EventCategory::Closure->value])
            ->between($monday, $monday->addDays(6))
            ->get();

        $days = [];
        foreach (TimetableEntry::DAYS as $day => $unused) {
            $date = $monday->addDays($day - 1);
            $periods = $byDay->get($day, collect());

            // Weekend days are listed only when something is planned on them.
            if ($day >= 6 && $periods->isEmpty()) {
                continue;
            }

            $days[] = [
                'day' => $day,
                'name' => TimetableEntry::dayName($day),
                'date' => $date,
                'today' => $date->isSameDay($today),
                'noClasses' => $closed->first(fn (SchoolEvent $e) => $e->covers($date)),
                'periods' => $periods->values(),
            ];
        }

        return $days;
    }
}
