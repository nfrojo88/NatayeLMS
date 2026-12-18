<?php

namespace App\Http\Controllers\School;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Enums\LeaveStatus;
use App\Domains\Timetable\Enums\StaffAbsenceReason;
use App\Domains\Timetable\Leave;
use App\Domains\Timetable\Models\LeaveRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff ask for leave; the academic director or admin answers (Decision #109).
 */
class LeaveController extends Controller
{
    public function __construct(
        private readonly Leave $leave,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(): View
    {
        $membership = $this->staff();

        return view('school.leave.index', [
            'requests' => LeaveRequest::where('membership_id', $membership->id)->with('decidedBy.user')->latest('starts_on')->limit(30)->get(),
            'canApprove' => $this->leave->canApprove(),
            'waiting' => $this->leave->canApprove() ? LeaveRequest::where('status', LeaveStatus::Pending)->where('membership_id', '!=', $membership->id)->count() : 0,
            'today' => $this->currentSchool->require()->today()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $membership = $this->staff();
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['required', Rule::enum(StaffAbsenceReason::class)],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], ['starts_on' => __('first day'), 'ends_on' => __('last day')]);

        $this->leave->request($membership, $data + ['note' => null]);

        return back()->with('status', __('Leave requested. You will be told when it is answered.'));
    }

    public function withdraw(LeaveRequest $leave): RedirectResponse
    {
        abort_unless($leave->membership_id === $this->staff()->id, 404);
        if ($leave->status === LeaveStatus::Pending) {
            $leave->update(['status' => LeaveStatus::Withdrawn]);
        }

        return back()->with('status', __('Request withdrawn.'));
    }

    public function requests(): View
    {
        abort_unless($this->leave->canApprove(), 403);
        $mine = $this->currentSchool->membership()->id;
        $pending = LeaveRequest::where('status', LeaveStatus::Pending)->where('membership_id', '!=', $mine)
            ->with('membership.user', 'membership.roles')->orderBy('starts_on')->get();

        return view('school.leave.requests', [
            'pending' => $pending,
            'missed' => $pending->mapWithKeys(fn (LeaveRequest $l) => [$l->id => $this->leave->missedLessons($l)]),
            'recent' => LeaveRequest::whereIn('status', [LeaveStatus::Approved, LeaveStatus::Declined])
                ->with('membership.user', 'decidedBy.user')->latest('decided_at')->limit(20)->get(),
        ]);
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:300']]);
        $this->leave->approve($leave, $data['decision_note'] ?? null);
        $leave->load('membership.user');

        return $leave->staff_absence_id !== null && $request->user()->can('timetable.manage')
            ? redirect()->route('school.cover.show', $leave->staff_absence_id)->with('status', __('Leave approved for :name. Choose who covers each lesson.', ['name' => $leave->membership->user->name]))
            : back()->with('status', __('Leave approved for :name.', ['name' => $leave->membership->user->name]));
    }

    public function decline(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['required', 'string', 'max:300']], [
            'decision_note.required' => __('Say why, so the member of staff understands.'),
        ]);
        $this->leave->decline($leave, $data['decision_note']);

        return back()->with('status', __('Leave declined.'));
    }

    private function staff(): SchoolMembership
    {
        $membership = $this->currentSchool->membership();
        abort_unless($membership?->isStaff(), 403);

        return $membership;
    }
}
