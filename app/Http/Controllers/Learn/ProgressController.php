<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Academics\Models\Term;
use App\Domains\Reporting\StudentProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Learn\Concerns\ResolvesStudent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My progress": the same report families see, for the student (Decision #122).
 */
class ProgressController extends Controller
{
    use ResolvesStudent;

    public function __invoke(Request $request, CurrentSchool $currentSchool, StudentProgress $progress): View
    {
        $student = $this->currentStudent($currentSchool);
        $school = $currentSchool->require();

        return view('learn.progress', [
            'student' => $student,
            'school' => $school,
            'report' => $progress->build($student, $school, $request->integer('term') ?: null),
            'termUrl' => fn (Term $term) => route('learn.progress', ['term' => $term->id]),
        ]);
    }
}
