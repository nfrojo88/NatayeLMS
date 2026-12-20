<?php

namespace App\Domains\StaffAttendance;

use App\Domains\Access\SystemRoles;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\StaffAttendance\Models\StaffAttendanceRecord;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Enums\LeaveStatus;
use App\Domains\Timetable\Models\LeaveRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The daily staff attendance register (Decision #120): the office marks
 * each staff member present, late or absent; approved leave fills itself
 * in; staff may check themselves in when the school allows it.
 */
class StaffAttendance
{
    public const DEFAULT_START = '08:00';

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public static function selfCheckIn(School $school): bool
    {
        return (bool) $school->setting('staff_check_in', false);
    }

    public static function startTime(School $school): string
    {
        return (string) $school->setting('staff_start_time', self::DEFAULT_START);
    }

    /**
     * Active staff of the school, by name.
     *
     * @return Collection<int, SchoolMembership>
     */
    public function staff(): Collection
    {
        return SchoolMembership::query()
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()))
            ->where('membership_status', MembershipStatus::Active)
            ->with(['user', 'roles'])
            ->get()
            ->filter(fn (SchoolMembership $m) => $m->user !== null)
            ->sortBy(fn (SchoolMembership $m) => mb_strtolower($m->user->name))
            ->values();
    }

    /**
     * Approved leave covering the day, by membership id.
     *
     * @return Collection<int, LeaveRequest>
     */
    public function leaveOn(CarbonImmutable $day): Collection
    {
        return LeaveRequest::where('status', LeaveStatus::Approved)
            ->whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day)
            ->get()->keyBy('membership_id');
    }

    /**
     * Every staff member with their record and leave for the day.
     *
     * @return Collection<int, array{membership: SchoolMembership, record: StaffAttendanceRecord|null, leave: LeaveRequest|null}>
     */
    public function day(CarbonImmutable $day): Collection
    {
        $records = StaffAttendanceRecord::whereDate('date', $day)->get()->keyBy('membership_id');
        $leave = $this->leaveOn($day);

        return $this->staff()->map(fn (SchoolMembership $m) => [
            'membership' => $m,
            'record' => $records->get($m->id),
            'leave' => $leave->get($m->id),
        ]);
    }

    /**
     * Save the office's register for a day. Staff on approved leave are
     * recorded as on leave, whatever was sent for them.
     *
     * @param  array<int, array{status?: string|null, arrived_at?: string|null, note?: string|null}>  $rows  by membership id
     */
    public function save(CarbonImmutable $day, array $rows): int
    {
        $this->checkDay($day);
        $saved = 0;

        foreach ($this->day($day) as ['membership' => $m, 'record' => $record, 'leave' => $leave]) {
            $row = $rows[$m->id] ?? [];
            $status = $leave !== null ? StaffAttendanceStatus::Leave : StaffAttendanceStatus::tryFrom((string) ($row['status'] ?? ''));
            if ($status === null) {
                continue;
            }
            $arrived = in_array($status, [StaffAttendanceStatus::Present, StaffAttendanceStatus::Late], true) ? ($row['arrived_at'] ?? null ?: $record?->arrived_at) : null;

            StaffAttendanceRecord::updateOrCreate(
                ['membership_id' => $m->id, 'date' => $day->toDateString()],
                [
                    'status' => $status,
                    'arrived_at' => $arrived,
                    'note' => filled($row['note'] ?? null) ? trim($row['note']) : ($leave?->reason->label()),
                    'recorded_by_membership_id' => $this->currentSchool->membership()?->id,
                ] + ($record === null ? ['self_checked_in' => false] : []),
            );
            $saved++;
        }

        return $saved;
    }

    /**
     * Mark everyone not yet marked (and not on leave) as present.
     */
    public function markRestPresent(CarbonImmutable $day): int
    {
        $this->checkDay($day);
        $count = 0;
        foreach ($this->day($day) as ['membership' => $m, 'record' => $record, 'leave' => $leave]) {
            if ($record !== null) {
                continue;
            }
            StaffAttendanceRecord::create([
                'membership_id' => $m->id,
                'date' => $day->toDateString(),
                'status' => $leave !== null ? StaffAttendanceStatus::Leave : StaffAttendanceStatus::Present,
                'note' => $leave?->reason->label(),
                'recorded_by_membership_id' => $this->currentSchool->membership()?->id,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * A staff member says they have arrived. Late after the school's start
     * time. The office can still correct it.
     */
    public function checkIn(SchoolMembership $membership): StaffAttendanceRecord
    {
        $school = $this->currentSchool->require();
        if (! self::selfCheckIn($school)) {
            throw ValidationException::withMessages(['check_in' => __('The school does not use self check-in.')]);
        }
        $today = $school->today();
        $this->checkDay($today);
        if ($this->leaveOn($today)->has($membership->id)) {
            throw ValidationException::withMessages(['check_in' => __('You are on approved leave today.')]);
        }
        $existing = StaffAttendanceRecord::where('membership_id', $membership->id)->whereDate('date', $today)->first();
        if ($existing !== null) {
            return $existing;
        }

        $now = CarbonImmutable::now($school->tz())->format('H:i');

        return StaffAttendanceRecord::create([
            'membership_id' => $membership->id,
            'date' => $today->toDateString(),
            'status' => $now > self::startTime($school) ? StaffAttendanceStatus::Late : StaffAttendanceStatus::Present,
            'arrived_at' => $now,
            'self_checked_in' => true,
            'recorded_by_membership_id' => $membership->id,
        ]);
    }

    public function checkOut(SchoolMembership $membership): ?StaffAttendanceRecord
    {
        $school = $this->currentSchool->require();
        $record = StaffAttendanceRecord::where('membership_id', $membership->id)->whereDate('date', $school->today())->first();
        if ($record === null || ! in_array($record->status, [StaffAttendanceStatus::Present, StaffAttendanceStatus::Late], true)) {
            throw ValidationException::withMessages(['check_in' => __('Check in first.')]);
        }
        $record->update(['left_at' => CarbonImmutable::now($school->tz())->format('H:i')]);

        return $record;
    }

    /**
     * School days of a month up to today: weekdays that are not holidays or
     * closures.
     *
     * @return list<CarbonImmutable>
     */
    public function schoolDays(CarbonImmutable $month): array
    {
        $today = $this->currentSchool->require()->today();
        $days = [];
        for ($d = $month->startOfMonth(); $d->lte($month->endOfMonth()) && $d->lte($today); $d = $d->addDay()) {
            if ($d->isWeekday() && SchoolEvent::noClassesOn($d) === null) {
                $days[] = $d;
            }
        }

        return $days;
    }

    /**
     * Counts for each staff member over a month.
     *
     * @return Collection<int, array{membership: SchoolMembership, counts: array<string, int>, unmarked: int, minutesLate: int}>
     */
    public function month(CarbonImmutable $month): Collection
    {
        $school = $this->currentSchool->require();
        $days = collect($this->schoolDays($month))->map->toDateString();
        $records = StaffAttendanceRecord::whereDate('date', '>=', $month->startOfMonth())->whereDate('date', '<=', $month->endOfMonth())
            ->get()->groupBy('membership_id');
        $start = self::startTime($school);

        return $this->staff()->map(function (SchoolMembership $m) use ($records, $days, $start) {
            $mine = $records->get($m->id, collect());
            $counts = [];
            foreach (StaffAttendanceStatus::cases() as $case) {
                $counts[$case->value] = $mine->where('status', $case)->count();
            }
            $late = $mine->where('status', StaffAttendanceStatus::Late)->filter(fn ($r) => $r->arrived_at !== null)
                ->sum(fn ($r) => max(0, self::minutes($r->arrived_at) - self::minutes($start)));

            return [
                'membership' => $m,
                'counts' => $counts,
                'unmarked' => $days->diff($mine->map(fn ($r) => $r->date->toDateString()))->count(),
                'minutesLate' => (int) $late,
            ];
        });
    }

    private static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time) + [0, 0]);

        return $h * 60 + $m;
    }

    private function checkDay(CarbonImmutable $day): void
    {
        $school = $this->currentSchool->require();
        if ($day->toDateString() > $school->today()->toDateString()) {
            throw ValidationException::withMessages(['date' => __('You cannot take attendance for a day that has not come yet.')]);
        }
        if (($closed = SchoolEvent::noClassesOn($day)) !== null) {
            throw ValidationException::withMessages(['date' => __('The school is closed on this day: :event.', ['event' => $closed->title])]);
        }
    }
}
