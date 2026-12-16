<?php

namespace App\Http\Controllers\Family;

use App\Domains\Meetings\MeetingBooking;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Guardians book a parent–teacher meeting for their child (Decision #90).
 * Any verified link may: a meeting is not academic data.
 */
class MeetingController extends Controller
{
    public function __construct(private readonly GuardianAccess $access) {}

    public function index(Request $request, Student $student, MeetingBooking $booking, CurrentSchool $currentSchool): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        $teachers = $booking->teachersOf($student);
        $slots = MeetingSlot::upcoming()
            ->whereIn('teacher_membership_id', $teachers->pluck('id'))
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->orderBy('starts_at')
            ->get();

        return view('family.meetings', [
            'student' => $student,
            'school' => $currentSchool->require(),
            'teachers' => $teachers,
            'booked' => $slots->where('student_id', $student->id)->values(),
            'free' => $slots->whereNull('student_id')->filter(fn (MeetingSlot $s) => $s->isOpenForChanges())->groupBy('teacher_membership_id'),
            'cancelled' => MeetingSlot::where('student_id', $student->id)->whereNotNull('cancelled_at')
                ->where('starts_at', '>', now()->subDays(14))->with('teacher.user')->orderBy('starts_at')->get(),
        ]);
    }

    public function book(Request $request, Student $student, MeetingBooking $booking): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        $data = $request->validate([
            'slot' => ['required', 'integer'],
            'parent_note' => ['nullable', 'string', 'max:500'],
        ], ['slot.required' => __('Choose a time.')]);
        $slot = MeetingSlot::find($data['slot']) ?? throw ValidationException::withMessages(['slot' => __('This time can no longer be booked.')]);

        $booking->book($slot, $student, $request->user(), $data['parent_note'] ?? null);

        return redirect()->route('family.meetings', $student)
            ->with('status', __('Meeting booked for :when. The teacher has been told.', ['when' => $booking->when($slot)]));
    }

    public function cancel(Request $request, Student $student, MeetingSlot $slot, MeetingBooking $booking): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        $booking->cancelByGuardian($slot, $student, $request->user());

        return redirect()->route('family.meetings', $student)->with('status', __('Meeting cancelled. The teacher has been told.'));
    }
}
