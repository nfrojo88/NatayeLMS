<?php

namespace App\Http\Controllers\Family;

use App\Domains\Attendance\Actions\SubmitAbsenceNote;
use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AbsenceReason;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Guardians report their child's absences (Decision #81). Any verified
 * link may: an absence note is not academic data.
 */
class AbsenceNoteController extends Controller
{
    public function __construct(private readonly GuardianAccess $access) {}

    public function index(Request $request, Student $student, CurrentSchool $currentSchool): View
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);

        return view('family.absence-notes', [
            'student' => $student,
            'link' => $link,
            'today' => $currentSchool->require()->today(),
            'notes' => AbsenceNote::where('student_id', $student->id)->latest('starts_on')->latest('id')->limit(30)->get(),
        ]);
    }

    public function store(Request $request, Student $student, SubmitAbsenceNote $submit): RedirectResponse
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);

        $submit->handle($student, $request->user(), self::validated($request), $link->guardian_id);

        return redirect()->route('family.absences.index', $student)
            ->with('status', __('Thank you. The school will look at the note.'));
    }

    public function withdraw(Request $request, Student $student, AbsenceNote $note): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($note->student_id === $student->id, 404);

        if (! $note->isPending()) {
            return back()->withErrors(['note' => __('This note has already been answered.')]);
        }

        $note->update(['status' => AbsenceNoteStatus::Withdrawn]);

        return back()->with('status', __('Note withdrawn.'));
    }

    /**
     * @return array{starts_on: string, ends_on?: ?string, reason: string, details?: ?string}
     */
    public static function validated(Request $request): array
    {
        return $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
            'reason' => ['required', Rule::enum(AbsenceReason::class)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
