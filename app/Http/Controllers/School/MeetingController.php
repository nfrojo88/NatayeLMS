<?php

namespace App\Http\Controllers\School;

use App\Domains\Meetings\MeetingBooking;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * A teacher's parent–teacher meeting times (Decision #90).
 */
class MeetingController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(): View
    {
        $membership = $this->currentSchool->membership();
        $school = $this->currentSchool->require();

        $slots = MeetingSlot::where('teacher_membership_id', $membership->id)
            ->where(fn ($q) => $q->whereNull('cancelled_at')->orWhere('starts_at', '>', now()))
            ->where('ends_at', '>', now()->subDays(14))
            ->with(['student.activeEnrollment.section.grade', 'bookedBy'])
            ->orderBy('starts_at')
            ->get();

        return view('school.meetings.index', [
            'upcoming' => $slots->filter(fn (MeetingSlot $s) => $s->ends_at->isFuture())
                ->groupBy(fn (MeetingSlot $s) => $school->local($s->starts_at, 'Y-m-d')),
            'past' => $slots->filter(fn (MeetingSlot $s) => ! $s->ends_at->isFuture() && $s->isBooked() && ! $s->isCancelled())->reverse()->values(),
            'school' => $school,
            'today' => $school->today(),
            'lengths' => MeetingSlot::LENGTHS,
        ]);
    }

    public function store(Request $request, MeetingBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'from' => ['required', 'date_format:H:i'],
            'to' => ['required', 'date_format:H:i'],
            'length' => ['required', 'integer', Rule::in(MeetingSlot::LENGTHS)],
            'location' => ['nullable', 'string', 'max:150'],
        ]);

        $count = $booking->offer($this->currentSchool->membership(), $data['date'], $data['from'], $data['to'], (int) $data['length'], $data['location'] ?? null);

        return redirect()->route('school.meetings.index')
            ->with('status', trans_choice(':count meeting time added. Parents of your students can book it now.|:count meeting times added. Parents of your students can book them now.', $count, ['count' => $count]));
    }

    public function withdraw(Request $request, MeetingSlot $slot, MeetingBooking $booking): RedirectResponse
    {
        abort_unless($slot->teacher_membership_id === $this->currentSchool->membership()->id, 404);
        abort_if($slot->isCancelled() || ! $slot->ends_at->isFuture(), 404);

        $request->validate(['cancel_reason' => ['nullable', 'string', 'max:255']]);
        $wasBooked = $slot->isBooked();
        $booking->withdraw($slot, $request->input('cancel_reason'));

        return back()->with('status', $wasBooked ? __('Meeting cancelled. The family has been told.') : __('Meeting time removed.'));
    }
}
