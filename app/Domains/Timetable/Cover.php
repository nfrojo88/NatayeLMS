<?php

namespace App\Domains\Timetable;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Models\CoverAssignment;
use App\Domains\Timetable\Models\StaffAbsence;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Http\Controllers\School\Academics\SectionController;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Teacher absences and cover lessons (Decision #102): the periods an absent
 * teacher misses, who is free to cover each one, and assigning cover.
 */
class Cover
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * Every timetabled period the teacher misses, day by day. Holidays and
     * closures are skipped.
     *
     * @return Collection<int, array{key: string, date: CarbonImmutable, entry: TimetableEntry, cover: ?CoverAssignment}>
     */
    public function missedPeriods(StaffAbsence $absence): Collection
    {
        $yearId = AcademicYear::where('is_current', true)->value('id');
        $entries = TimetableEntry::where('teacher_membership_id', $absence->membership_id)
            ->where('academic_year_id', $yearId)
            ->with(['subject', 'section.grade'])
            ->orderBy('starts_at')
            ->get()
            ->groupBy('day_of_week');
        $covers = CoverAssignment::where('staff_absence_id', $absence->id)->with('coverTeacher.user')->get()
            ->keyBy(fn (CoverAssignment $c) => self::key($c->class_timetable_id, $c->cover_date));

        $periods = collect();
        for ($date = $absence->starts_on; $date->lte($absence->ends_on); $date = $date->addDay()) {
            if (! $entries->has($date->isoWeekday()) || SchoolEvent::noClassesOn($date) !== null) {
                continue;
            }
            foreach ($entries->get($date->isoWeekday()) as $entry) {
                $key = self::key($entry->id, $date);
                $periods->push(['key' => $key, 'date' => $date, 'entry' => $entry, 'cover' => $covers->get($key)]);
            }
        }

        return $periods;
    }

    /**
     * Teachers with no class of their own and no other cover at that time,
     * who are not away that day; those with the fewest covers that day first.
     *
     * @return Collection<int, SchoolMembership>
     */
    public function freeTeachers(CarbonImmutable $date, TimetableEntry $entry): Collection
    {
        $overlapping = fn ($q) => $q->where('day_of_week', $date->isoWeekday())
            ->where('academic_year_id', $entry->academic_year_id)
            ->where('starts_at', '<', $entry->ends_at)
            ->where('ends_at', '>', $entry->starts_at);

        $away = StaffAbsence::covering($date)->pluck('membership_id');
        $teaching = TimetableEntry::where($overlapping)->whereNotNull('teacher_membership_id')->pluck('teacher_membership_id');
        $covering = CoverAssignment::whereDate('cover_date', $date->toDateString())
            ->where('class_timetable_id', '!=', $entry->id)
            ->whereHas('entry', $overlapping)
            ->pluck('cover_membership_id');
        $busy = $away->concat($teaching)->concat($covering)->filter()->unique();

        $coversThatDay = CoverAssignment::whereDate('cover_date', $date->toDateString())
            ->where('class_timetable_id', '!=', $entry->id)
            ->whereNotNull('cover_membership_id')
            ->selectRaw('cover_membership_id, count(*) as total')->groupBy('cover_membership_id')
            ->toBase()->pluck('total', 'cover_membership_id');

        return SectionController::teacherOptions()
            ->reject(fn (SchoolMembership $m) => $busy->contains($m->id))
            ->each(fn (SchoolMembership $m) => $m->setAttribute('covers_that_day', (int) ($coversThatDay[$m->id] ?? 0)))
            ->sortBy(fn (SchoolMembership $m) => [$m->covers_that_day, $m->user->name])
            ->values();
    }

    /**
     * Save the cover teachers for an absence: key "entry|date" => membership
     * id, or null to leave the period uncovered. Returns how many changed.
     *
     * @param  array<string, int|string|null>  $choices
     */
    public function assign(StaffAbsence $absence, array $choices): int
    {
        $periods = $this->missedPeriods($absence)->keyBy('key');
        $me = $this->currentSchool->membership();
        $changed = 0;

        foreach ($choices as $key => $membershipId) {
            $period = $periods->get($key);
            if ($period === null) {
                continue;
            }
            $membershipId = $membershipId === null || $membershipId === '' ? null : (int) $membershipId;
            $current = $period['cover'];

            if ($current?->cover_membership_id === $membershipId) {
                continue;
            }

            if ($membershipId === null) {
                $current?->delete();
                $changed++;

                continue;
            }

            $free = $this->freeTeachers($period['date'], $period['entry']);
            if (! $free->contains('id', $membershipId)) {
                throw ValidationException::withMessages(['cover' => __(':subject on :date: that teacher is not free then.', [
                    'subject' => $period['entry']->subject->name.' · '.$period['entry']->section->label(),
                    'date' => $period['date']->translatedFormat('D M j').' '.$period['entry']->timeRange(),
                ])]);
            }

            $cover = CoverAssignment::updateOrCreate(
                ['class_timetable_id' => $period['entry']->id, 'cover_date' => $period['date']->toDateString()],
                ['staff_absence_id' => $absence->id, 'cover_membership_id' => $membershipId, 'assigned_by_membership_id' => $me?->id],
            );
            $this->notify($cover, $period['entry'], $period['date'], $free->firstWhere('id', $membershipId), $absence);
            $changed++;
        }

        return $changed;
    }

    /**
     * Cover lessons for a teacher's week, and the days they are away, to
     * show on "My timetable".
     *
     * @param  list<array<string, mixed>>  $days  from WeekTimetable::week()
     * @return list<array<string, mixed>>
     */
    public function annotateTeacherWeek(array $days, int $membershipId): array
    {
        if ($days === []) {
            return $days;
        }
        [$from, $to] = [$days[0]['date'], end($days)['date']];

        $covers = CoverAssignment::where('cover_membership_id', $membershipId)
            ->whereBetween('cover_date', [$from->toDateString(), $to->toDateString()])
            ->with(['entry.subject', 'entry.section.grade', 'absence.membership.user'])
            ->get()
            ->groupBy(fn (CoverAssignment $c) => $c->cover_date->toDateString());
        $away = StaffAbsence::where('membership_id', $membershipId)
            ->whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString())->get();

        return array_map(fn (array $day) => $day + [
            'covers' => $covers->get($day['date']->toDateString(), collect())->sortBy('entry.starts_at')->values(),
            'away' => $away->contains(fn (StaffAbsence $a) => $a->includes($day['date'])),
        ], $days);
    }

    /**
     * For students and families: on each day, the periods whose teacher is
     * away, with the cover teacher's name (or null when not covered yet).
     *
     * @param  list<array<string, mixed>>  $days
     * @return list<array<string, mixed>>
     */
    public function annotateClassWeek(array $days): array
    {
        if ($days === []) {
            return $days;
        }
        [$from, $to] = [$days[0]['date'], end($days)['date']];
        $absences = StaffAbsence::whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString())->get();
        if ($absences->isEmpty()) {
            return array_map(fn (array $day) => $day + ['away' => []], $days);
        }
        $covers = CoverAssignment::whereBetween('cover_date', [$from->toDateString(), $to->toDateString()])
            ->with('coverTeacher.user')->get()
            ->keyBy(fn (CoverAssignment $c) => self::key($c->class_timetable_id, $c->cover_date));

        return array_map(function (array $day) use ($absences, $covers) {
            $away = [];
            foreach ($day['periods'] as $period) {
                $isAway = $absences->contains(fn (StaffAbsence $a) => $a->membership_id === $period->teacher_membership_id
                    && $a->includes($day['date']));
                if ($isAway) {
                    $away[$period->id] = $covers->get(self::key($period->id, $day['date']))?->coverTeacher?->user?->name;
                }
            }

            return $day + ['away' => $away];
        }, $days);
    }

    /**
     * Every missed period on one day, for the staffroom cover sheet.
     *
     * @return Collection<int, array{absence: StaffAbsence, date: CarbonImmutable, entry: TimetableEntry, cover: ?CoverAssignment}>
     */
    public function sheet(CarbonImmutable $date): Collection
    {
        return StaffAbsence::covering($date)->with('membership.user')->get()
            ->flatMap(fn (StaffAbsence $absence) => $this->missedPeriods($absence)
                ->filter(fn (array $p) => $p['date']->toDateString() === $date->toDateString())
                ->map(fn (array $p) => $p + ['absence' => $absence]))
            ->sortBy(fn (array $p) => [(string) $p['entry']->starts_at, $p['entry']->section->label()])
            ->values();
    }

    public static function key(int $entryId, CarbonImmutable|string $date): string
    {
        return $entryId.'|'.($date instanceof CarbonImmutable ? $date->toDateString() : $date);
    }

    private function notify(CoverAssignment $cover, TimetableEntry $entry, CarbonImmutable $date, SchoolMembership $teacher, StaffAbsence $absence): void
    {
        $school = $this->currentSchool->require();
        $absence->loadMissing('membership.user');
        $teacher->loadMissing('user');

        $teacher->user->notify(new SchoolNotification(
            $school->id,
            $school->name,
            SchoolNotification::KIND_COVER,
            "Cover: {$entry->subject->name} · {$entry->section->label()}",
            $date->format('D M j').', '.$entry->timeRange().($entry->room ? ", room {$entry->room}" : '').". {$absence->membership->user->name} is away.",
            route('timetable.mine'),
        ));
    }
}
