<?php

namespace App\Domains\Facilities;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Facilities\Models\Room;
use App\Domains\Facilities\Models\RoomBooking;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Models\TimetableEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Booking shared rooms (Decision #111). A booking may not overlap another
 * booking of the room, or a timetabled lesson whose room has the same name.
 */
class RoomBookings
{
    public const DAYS_AHEAD = 60;

    public const MAX_UPCOMING = 10;

    public const OPENS = '06:00';

    public const CLOSES = '20:00';

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function canManage(): bool
    {
        return Gate::allows('rooms.manage');
    }

    public function today(): string
    {
        return $this->currentSchool->require()->today()->toDateString();
    }

    /**
     * @param  array{booked_on: string, starts_at: string, ends_at: string, purpose: string, section_id?: int|null}  $data
     */
    public function book(Room $room, SchoolMembership $by, array $data): RoomBooking
    {
        abort_unless($room->is_active, 404);
        $date = $data['booked_on'];
        $starts = substr($data['starts_at'], 0, 5);
        $ends = substr($data['ends_at'], 0, 5);
        $today = $this->today();

        if ($date < $today) {
            throw ValidationException::withMessages(['booked_on' => __('Choose today or a later day.')]);
        }
        if ($date > CarbonImmutable::parse($today)->addDays(self::DAYS_AHEAD)->toDateString()) {
            throw ValidationException::withMessages(['booked_on' => __('Rooms can be booked up to :days days ahead.', ['days' => self::DAYS_AHEAD])]);
        }
        if ($ends <= $starts) {
            throw ValidationException::withMessages(['ends_at' => __('The booking must end after it starts.')]);
        }
        if ($starts < self::OPENS || $ends > self::CLOSES) {
            throw ValidationException::withMessages(['starts_at' => __('Rooms can be booked between :opens and :closes.', ['opens' => self::OPENS, 'closes' => self::CLOSES])]);
        }
        if ($date === $today && $ends <= $this->currentSchool->require()->local(now(), 'H:i')) {
            throw ValidationException::withMessages(['ends_at' => __('That time has already passed.')]);
        }
        $section = null;
        if (! empty($data['section_id'])) {
            $section = Section::whereHas('academicYear', fn ($q) => $q->where('is_current', true))->find($data['section_id']);
            if ($section === null) {
                throw ValidationException::withMessages(['section_id' => __('Choose a class from the list.')]);
            }
        }
        $upcoming = RoomBooking::active()->where('membership_id', $by->id)->where('booked_on', '>=', $today)->count();
        if ($upcoming >= self::MAX_UPCOMING) {
            throw ValidationException::withMessages(['booked_on' => __('You already have :count room bookings coming up. Cancel one you no longer need first.', ['count' => self::MAX_UPCOMING])]);
        }

        return DB::transaction(function () use ($room, $by, $date, $starts, $ends, $data, $section) {
            Room::whereKey($room->id)->lockForUpdate()->first();

            $clash = RoomBooking::active()->where('room_id', $room->id)->whereDate('booked_on', $date)
                ->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->with('membership.user')->first();
            if ($clash !== null) {
                throw ValidationException::withMessages(['starts_at' => __(':room is already booked :time by :name.', [
                    'room' => $room->name, 'time' => $clash->timeRange(), 'name' => $clash->membership?->user?->name ?? __('someone else'),
                ])]);
            }
            $lesson = $this->lessons($room, CarbonImmutable::parse($date)->dayOfWeekIso)
                ->first(fn (TimetableEntry $e) => substr((string) $e->starts_at, 0, 5) < $ends && substr((string) $e->ends_at, 0, 5) > $starts);
            if ($lesson !== null) {
                throw ValidationException::withMessages(['starts_at' => __(':room has a timetabled lesson then: :class :subject, :time.', [
                    'room' => $room->name, 'class' => $lesson->section->label(), 'subject' => $lesson->subject?->name ?? '', 'time' => $lesson->timeRange(),
                ])]);
            }

            return RoomBooking::create([
                'room_id' => $room->id,
                'membership_id' => $by->id,
                'section_id' => $section?->id,
                'booked_on' => $date,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'purpose' => trim($data['purpose']),
            ]);
        });
    }

    /**
     * The booker can cancel their own booking; a room manager can cancel any,
     * and the booker is told why.
     */
    public function cancel(RoomBooking $booking, SchoolMembership $by, ?string $reason): void
    {
        $own = $booking->membership_id === $by->id;
        abort_unless($own || $this->canManage(), 403);
        if ($booking->cancelled_at !== null) {
            return;
        }
        if ($booking->booked_on->toDateString() < $this->today()) {
            throw ValidationException::withMessages(['booking' => __('Past bookings cannot be cancelled.')]);
        }
        if (! $own && blank($reason)) {
            throw ValidationException::withMessages(['cancel_reason' => __('Say why, so the member of staff understands.')]);
        }

        $booking->update(['cancelled_at' => now(), 'cancelled_by_membership_id' => $by->id, 'cancel_reason' => $reason]);

        $booking->loadMissing('membership.user', 'room');
        if (! $own && $booking->membership?->user !== null) {
            $school = $this->currentSchool->require();
            $booking->membership->user->notify(new SchoolNotification($school->id, $school->name, SchoolNotification::KIND_ROOM,
                'Room booking cancelled',
                "Your booking of {$booking->room->name} on {$booking->booked_on->format('D j M')}, {$booking->timeRange()}, was cancelled. Reason: {$reason}",
                route('school.rooms.show', $booking->room)));
        }
    }

    /**
     * The week from the given Monday: each day's lessons and bookings in the room.
     *
     * @return list<array{date: CarbonImmutable, items: Collection<int, array{time: string, title: string, who: string, booking: ?RoomBooking}>}>
     */
    public function week(Room $room, CarbonImmutable $monday): array
    {
        $bookings = RoomBooking::active()->where('room_id', $room->id)
            ->whereBetween('booked_on', [$monday->toDateString(), $monday->addDays(6)->toDateString()])
            ->with('membership.user', 'section.grade')->orderBy('starts_at')->get()
            ->groupBy(fn (RoomBooking $b) => $b->booked_on->toDateString());
        $lessons = $this->lessons($room)->groupBy('day_of_week');

        $days = [];
        foreach (range(0, 6) as $offset) {
            $date = $monday->addDays($offset);
            $items = collect($lessons->get($date->dayOfWeekIso, []))->map(fn (TimetableEntry $e) => [
                'time' => $e->timeRange(),
                'title' => trim($e->section->label().' '.($e->subject?->name ?? '')),
                'who' => $e->teacher?->user?->name ?? '',
                'booking' => null,
            ])->concat(collect($bookings->get($date->toDateString(), []))->map(fn (RoomBooking $b) => [
                'time' => $b->timeRange(),
                'title' => $b->purpose.($b->section ? ' · '.$b->section->label() : ''),
                'who' => $b->membership?->user?->name ?? '',
                'booking' => $b,
            ]))->sortBy('time')->values();

            if ($offset < 5 || $items->isNotEmpty()) {
                $days[] = ['date' => $date, 'items' => $items];
            }
        }

        return $days;
    }

    /**
     * This year's timetabled lessons held in the room, matched by name.
     *
     * @return Collection<int, TimetableEntry>
     */
    private function lessons(Room $room, ?int $day = null): Collection
    {
        $yearId = AcademicYear::where('is_current', true)->value('id');
        if ($yearId === null) {
            return collect();
        }

        return TimetableEntry::where('academic_year_id', $yearId)->where('room', $room->name)
            ->when($day !== null, fn ($q) => $q->where('day_of_week', $day))
            ->with('section.grade', 'subject', 'teacher.user')->orderBy('starts_at')->get();
    }
}
