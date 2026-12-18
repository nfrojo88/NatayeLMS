<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\Section;
use App\Domains\Facilities\Models\Room;
use App\Domains\Facilities\Models\RoomBooking;
use App\Domains\Facilities\RoomBookings;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Booking shared rooms such as a lab or the hall (Decision #111).
 */
class RoomController extends Controller
{
    public function __construct(
        private readonly RoomBookings $rooms,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(): View
    {
        $membership = $this->staff();
        $today = $this->rooms->today();

        return view('school.rooms.index', [
            'rooms' => Room::query()->when(! $this->rooms->canManage(), fn ($q) => $q->active())->orderByDesc('is_active')->orderBy('name')->get(),
            'mine' => RoomBooking::active()->where('membership_id', $membership->id)->where('booked_on', '>=', $today)
                ->with('room', 'section.grade')->orderBy('booked_on')->orderBy('starts_at')->get(),
            'todays' => RoomBooking::active()->whereDate('booked_on', $today)->with('room', 'membership.user')->orderBy('starts_at')->get(),
            'canManage' => $this->rooms->canManage(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->staff();
        $room = Room::create($this->validated($request));

        return redirect()->route('school.rooms.show', $room)->with('status', __(':room can now be booked.', ['room' => $room->name]));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $this->staff();
        $room->update($this->validated($request, $room) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Room saved.'));
    }

    public function show(Request $request, Room $room): View
    {
        $this->staff();
        abort_unless($room->is_active || $this->rooms->canManage(), 404);
        $today = CarbonImmutable::parse($this->rooms->today());
        $week = (string) $request->query('week', '');
        $monday = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $week) === 1 ? CarbonImmutable::parse($week) : $today)->startOfWeek(CarbonImmutable::MONDAY);

        return view('school.rooms.show', [
            'room' => $room,
            'monday' => $monday,
            'days' => $this->rooms->week($room, $monday),
            'today' => $today->toDateString(),
            'sections' => $this->sections(),
            'me' => $this->currentSchool->membership()->id,
            'canManage' => $this->rooms->canManage(),
        ]);
    }

    public function book(Request $request, Room $room): RedirectResponse
    {
        $membership = $this->staff();
        $data = $request->validate([
            'booked_on' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'purpose' => ['required', 'string', 'max:120'],
            'section_id' => ['nullable', 'integer'],
        ], [], ['booked_on' => __('day'), 'starts_at' => __('start'), 'ends_at' => __('end')]);

        $booking = $this->rooms->book($room, $membership, $data);

        return redirect()->route('school.rooms.show', [$room, 'week' => $booking->booked_on->toDateString()])
            ->with('status', __(':room booked for :date, :time.', ['room' => $room->name, 'date' => $booking->booked_on->translatedFormat('D, M j'), 'time' => $booking->timeRange()]));
    }

    public function cancel(Request $request, RoomBooking $booking): RedirectResponse
    {
        $membership = $this->staff();
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:200']]);
        $this->rooms->cancel($booking, $membership, $data['cancel_reason'] ?? null);

        return back()->with('status', __('Booking cancelled.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('rooms')->where('school_id', $this->currentSchool->require()->id)->ignore($room?->id)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);
    }

    /** @return Collection<int, Section> */
    private function sections(): Collection
    {
        return Section::whereHas('academicYear', fn ($q) => $q->where('is_current', true))
            ->with('grade')->get()->sortBy(fn (Section $s) => [$s->grade->sequence, $s->name])->values();
    }

    private function staff(): SchoolMembership
    {
        $membership = $this->currentSchool->membership();
        abort_unless($membership?->isStaff(), 403);

        return $membership;
    }
}
