<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Models\Section;
use App\Domains\People\IdCards;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Printable student ID cards for a section or one student (Decision #100).
 */
class IdCardController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly IdCards $cards,
    ) {}

    public function section(Request $request, Section $section): View
    {
        $section->load('grade');
        $students = $section->activeEnrollments()->with('student')->get()->pluck('student')->filter()
            ->sortBy(fn (Student $s) => [$s->first_name, $s->last_name])->values();

        return $this->render($request, $students, $section->label(), route('school.academics.sections.show', $section));
    }

    public function student(Request $request, Student $student): View
    {
        return $this->render($request, collect([$student]), $student->fullName(), route('school.students.show', $student));
    }

    /**
     * @param  Collection<int, Student>  $students
     */
    private function render(Request $request, Collection $students, string $label, string $back): View
    {
        // Guardian phone numbers only for staff who manage guardians, and only when asked.
        $canContacts = Gate::allows('guardians.manage');
        $withContacts = $canContacts && $request->boolean('contacts');
        $school = $this->currentSchool->require();

        return view('school.print.id-cards', [
            'school' => $school,
            'label' => $label,
            'back' => $back,
            'cards' => $this->cards->cards($school, $students, $withContacts),
            'canContacts' => $canContacts,
            'withContacts' => $withContacts,
        ]);
    }
}
