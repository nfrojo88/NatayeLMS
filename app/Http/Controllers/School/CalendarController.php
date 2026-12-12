<?php

namespace App\Http\Controllers\School;

use App\Domains\Calendar\Enums\EventAudience;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The school calendar (Decision #75). Every member sees it; staff see
 * staff-only events too. Changes need calendar.manage.
 */
class CalendarController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(Request $request): View
    {
        $today = $this->currentSchool->require()->today()->toImmutable();
        $month = $this->month($request->query('month'), $today);
        $gridStart = $month->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $events = SchoolEvent::visibleTo($this->currentSchool->membership())->between($gridStart, $gridEnd)->get();

        $weeks = [];
        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay()) {
            $weeks[intdiv($gridStart->diffInDays($day), 7)][] = [
                'date' => $day,
                'inMonth' => $day->month === $month->month,
                'events' => $events->filter(fn (SchoolEvent $e) => $e->covers($day))->values(),
            ];
        }

        return view('school.calendar.index', [
            'month' => $month,
            'today' => $today,
            'weeks' => $weeks,
            'events' => $events->filter(fn (SchoolEvent $e) => $e->ends_on->gte($month) && $e->starts_on->lte($month->endOfMonth()))->values(),
        ]);
    }

    public function create(Request $request): View
    {
        $event = new SchoolEvent(['category' => EventCategory::Event, 'audience' => EventAudience::Everyone]);
        $day = $this->day($request->query('date'));
        $event->starts_on = $day;
        $event->ends_on = $day;

        return view('school.calendar.form', ['event' => $event]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = SchoolEvent::create($this->validated($request) + [
            'created_by_membership_id' => $this->currentSchool->membership()->id,
        ]);

        return redirect()->route('school.calendar.index', ['month' => $event->starts_on->format('Y-m')])
            ->with('status', __('Added to the calendar.'));
    }

    public function edit(SchoolEvent $event): View
    {
        return view('school.calendar.form', ['event' => $event]);
    }

    public function update(Request $request, SchoolEvent $event): RedirectResponse
    {
        $event->update($this->validated($request));

        return redirect()->route('school.calendar.index', ['month' => $event->starts_on->format('Y-m')])
            ->with('status', __('Calendar event saved.'));
    }

    public function destroy(SchoolEvent $event): RedirectResponse
    {
        $month = $event->starts_on->format('Y-m');
        $event->delete();

        return redirect()->route('school.calendar.index', ['month' => $month])
            ->with('status', __('Removed from the calendar.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::enum(EventCategory::class)],
            'audience' => ['required', Rule::enum(EventAudience::class)],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:2100-01-01'],
        ]);

        $data['ends_on'] = $data['ends_on'] ?? $data['starts_on'];

        if (CarbonImmutable::parse($data['starts_on'])->diffInDays(CarbonImmutable::parse($data['ends_on'])) >= SchoolEvent::MAX_DAYS) {
            throw ValidationException::withMessages([
                'ends_on' => __('An event can last at most :days days.', ['days' => SchoolEvent::MAX_DAYS]),
            ]);
        }

        // Days without classes concern everyone: they are never staff-only.
        if (EventCategory::from($data['category'])->noClasses()) {
            $data['audience'] = EventAudience::Everyone->value;
        }

        return $data;
    }

    private function month(mixed $value, CarbonImmutable $today): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $value, $m)) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], 1);
        }

        return $today->startOfMonth();
    }

    private function day(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^20\d\d-\d\d-\d\d$/', $value) && strtotime($value) !== false) {
            return CarbonImmutable::parse($value);
        }

        return $this->currentSchool->require()->today()->toImmutable();
    }
}
