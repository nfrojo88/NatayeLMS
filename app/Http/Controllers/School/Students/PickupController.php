<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Section;
use App\Domains\People\Models\EarlyDeparture;
use App\Domains\People\Models\PickupContact;
use App\Domains\People\Models\Student;
use App\Domains\People\Pickup;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pickup list and early departures for staff (Decision #105).
 */
class PickupController extends Controller
{
    public function __construct(
        private readonly Pickup $pickup,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function show(Request $request, Student $student): View
    {
        abort_unless($this->pickup->staffCanView($student), 403);

        return view('school.pickup.show', [
            'student' => $student->loadMissing('activeEnrollment.section.grade'),
            'guardians' => $this->pickup->guardians($student),
            'contacts' => $this->pickup->contacts($student),
            'departures' => EarlyDeparture::where('student_id', $student->id)->with('recordedBy.user')->latest('left_at')->limit(20)->get(),
            'canRecord' => $this->pickup->canRecordDeparture($student),
            'canManage' => $request->user()->can('students.manage'),
            'contactAction' => route('school.students.pickup.contacts.store', $student),
            'removeRoute' => fn (PickupContact $c) => route('school.students.pickup.contacts.destroy', [$student, $c]),
            'back' => $request->user()->can('students.view') ? [route('school.students.show', $student), $student->fullName()] : null,
        ]);
    }

    public function depart(Request $request, Student $student): RedirectResponse
    {
        abort_unless($this->pickup->canRecordDeparture($student), 403);

        $data = $request->validate([
            'contact' => ['required', 'string', 'max:20'],
            'other_name' => ['required_if:contact,other', 'nullable', 'string', 'max:120'],
            'checked' => ['required_if:contact,other', 'accepted_if:contact,other'],
            'reason' => ['required', 'string', 'max:200'],
            'time' => ['nullable', 'date_format:H:i'],
        ], [
            'checked.required_if' => __('Someone not on the list may only collect the student after you have checked with a parent.'),
            'checked.accepted_if' => __('Someone not on the list may only collect the student after you have checked with a parent.'),
        ], ['other_name' => __('name')]);

        if ($data['contact'] !== 'other' && ! preg_match('/^[gc]:\d+$/', $data['contact'])) {
            throw ValidationException::withMessages(['contact' => __('Choose who collected the student.')]);
        }

        $departure = $this->pickup->recordDeparture($student, $data);

        return redirect()->route('school.students.pickup', $student)
            ->with('status', __(':name left with :person. The family has been told.', ['name' => $student->first_name, 'person' => $departure->collected_by]));
    }

    public function storeContact(Request $request, Student $student): RedirectResponse
    {
        self::addContact($request, $student);

        return back()->with('status', __('Added to the pickup list.'));
    }

    public function destroyContact(Student $student, PickupContact $contact): RedirectResponse
    {
        abort_unless($contact->student_id === $student->id, 404);
        $contact->delete();

        return back()->with('status', __('Removed from the pickup list.'));
    }

    /** The gate list for a section: who may collect each student. */
    public function sectionList(Request $request, Section $section): View
    {
        abort_unless($request->user()->can('students.view') || $section->homeroom_membership_id === $this->currentSchool->membership()?->id, 403);
        $section->loadMissing('grade', 'academicYear');

        $students = Student::whereIn('id', $section->enrollments()->where('status', EnrollmentStatus::Active)->pluck('student_id'))
            ->orderBy('first_name')->orderBy('last_name')->get();

        return view('school.print.pickup-list', [
            'section' => $section,
            'rows' => $students->map(fn (Student $s) => [
                'student' => $s,
                'guardians' => $this->pickup->guardians($s),
                'contacts' => $this->pickup->contacts($s),
            ]),
        ]);
    }

    public static function addContact(Request $request, Student $student): PickupContact
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        if (PickupContact::where('student_id', $student->id)->count() >= PickupContact::MAX_PER_STUDENT) {
            throw ValidationException::withMessages(['full_name' => __('The list can hold :count people. Remove someone first.', ['count' => PickupContact::MAX_PER_STUDENT])]);
        }

        return PickupContact::create($data + ['student_id' => $student->id, 'added_by_user_id' => $request->user()->id]);
    }
}
