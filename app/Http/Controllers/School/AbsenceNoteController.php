<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Attendance\Actions\ReviewAbsenceNote;
use App\Domains\Attendance\Actions\SubmitAbsenceNote;
use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Family\AbsenceNoteController as FamilyAbsenceNotes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Absence notes waiting for the school, answered ones, and notes the
 * school writes down itself (Decision #81). Needs attendance.approve.
 */
class AbsenceNoteController extends Controller
{
    public function index(Request $request, CurrentSchool $currentSchool): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(AbsenceNoteStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = AbsenceNoteStatus::tryFrom($filters['status'] ?? '') ?? AbsenceNoteStatus::Pending;

        return view('school.absence-notes.index', [
            'status' => $status,
            'filters' => $filters,
            'today' => $currentSchool->require()->today(),
            'waiting' => AbsenceNote::where('status', AbsenceNoteStatus::Pending)->count(),
            'notes' => AbsenceNote::where('status', $status)
                ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->whereHas('student', fn (Builder $s) => $s
                    ->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('admission_number', 'like', "%{$term}%")))
                ->with(['student', 'guardian', 'submittedBy', 'reviewedBy'])
                ->when($status === AbsenceNoteStatus::Pending, fn (Builder $q) => $q->orderBy('starts_on'), fn (Builder $q) => $q->latest('reviewed_at')->latest('id'))
                ->paginate(30)
                ->withQueryString(),
            'students' => Student::whereHas('enrollments', fn (Builder $q) => $q->where('status', EnrollmentStatus::Active))
                ->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'middle_name', 'last_name', 'admission_number']),
        ]);
    }

    /**
     * A note the school was given by phone or on paper: accepted at once.
     */
    public function store(Request $request, SubmitAbsenceNote $submit): RedirectResponse
    {
        $request->validate(['student_id' => ['required', 'integer', InSchool::exists('students')]]);
        $student = Student::findOrFail($request->integer('student_id'));

        $submit->handle($student, $request->user(), FamilyAbsenceNotes::validated($request), acceptNow: true);

        return back()->with('status', __('Absence note for :name recorded and accepted.', ['name' => $student->fullName()]));
    }

    public function review(Request $request, AbsenceNote $note, ReviewAbsenceNote $review): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'decline'])],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $accept = $data['decision'] === 'accept';
        $excused = $review->handle($note, $request->user(), $accept, $data['review_note'] ?? null);

        return back()->with('status', $accept
            ? trans_choice('{0} Note accepted.|{1} Note accepted; :count absence was excused.|[2,*] Note accepted; :count absences were excused.', $excused)
            : __('Note not accepted. The family has been told.'));
    }
}
