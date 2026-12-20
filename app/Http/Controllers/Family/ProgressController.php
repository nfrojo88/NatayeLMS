<?php

namespace App\Http\Controllers\Family;

use App\Domains\Academics\Models\Term;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\StudentProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The progress report for a guardian with academic access (Decision #122).
 */
class ProgressController extends Controller
{
    public function __construct(
        private readonly GuardianAccess $access,
        private readonly CurrentSchool $currentSchool,
        private readonly StudentProgress $progress,
    ) {}

    public function show(Request $request, Student $student): View
    {
        return view('family.progress', $this->data($request, $student));
    }

    public function print(Request $request, Student $student): View
    {
        return view('progress.print', $this->data($request, $student) + [
            'back' => route('family.progress', ['student' => $student, 'term' => $request->integer('term') ?: null]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request, Student $student): array
    {
        $link = $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($link->can_view_academic, 403, __('Your link to this student does not include school work and results.'));

        $school = $this->currentSchool->require();

        return [
            'student' => $student,
            'school' => $school,
            'report' => $this->progress->build($student, $school, $request->integer('term') ?: null),
            'termUrl' => fn (Term $term) => route('family.progress', ['student' => $student, 'term' => $term->id]),
            'printUrl' => route('family.progress.print', ['student' => $student, 'term' => $request->integer('term') ?: null]),
        ];
    }
}
