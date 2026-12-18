<?php

namespace App\Http\Controllers\School\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\People\Behaviour;
use App\Domains\People\Enums\BehaviourCategory;
use App\Domains\People\Enums\BehaviourKind;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Students\BehaviourController as StudentBehaviourController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Behaviour notes from a class page (Decision #101): the class's students
 * with this term's praise and concerns, and a quick form.
 */
class BehaviourController extends Controller
{
    public function __construct(
        private readonly Behaviour $behaviour,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(ClassOffering $offering): View
    {
        abort_unless($this->behaviour->canRecordFor($offering), 403);
        $offering->load(['subject', 'section.grade', 'academicYear']);

        $today = $this->currentSchool->require()->today();
        $students = Student::whereIn('id', RecordAttendance::roster($offering))->orderBy('first_name')->orderBy('last_name')->get();
        $term = Term::where('academic_year_id', $offering->academic_year_id)
            ->whereDate('start_date', '<=', $today->toDateString())->whereDate('end_date', '>=', $today->toDateString())->first();

        return view('school.behaviour.class', [
            'offering' => $offering,
            'students' => $students,
            'term' => $term,
            'counts' => $term === null ? collect() : $this->behaviour->counts($students->pluck('id'), $term->start_date, $term->end_date),
            'notes' => BehaviourNote::where('class_offering_id', $offering->id)
                ->with(['student', 'writtenBy.user', 'offering.subject'])
                ->orderByDesc('noted_on')->orderByDesc('id')
                ->limit(30)->get(),
            'behaviour' => $this->behaviour,
            'today' => $today,
            'kinds' => BehaviourKind::cases(),
            'categories' => BehaviourCategory::cases(),
        ]);
    }

    public function store(Request $request, ClassOffering $offering): RedirectResponse
    {
        abort_unless($this->behaviour->canRecordFor($offering), 403);

        $roster = RecordAttendance::roster($offering);
        $data = StudentBehaviourController::validated($request, $this->currentSchool, [
            'student_id' => ['required', 'integer', Rule::in($roster->all())],
        ]);

        $note = $this->behaviour->record(Student::findOrFail($data['student_id']), $data, $offering);

        return redirect()->route('school.classes.behaviour', $offering)
            ->with('status', $note->shared_with_family ? __('Note saved and shared with the family.') : __('Note saved. Only staff can see it.'));
    }
}
