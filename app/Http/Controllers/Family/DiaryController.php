<?php

namespace App\Http\Controllers\Family;

use App\Domains\Learning\ClassDiary;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The class diary of a child's classes, for guardians with academic access
 * (Decision #92): homework is coursework.
 */
class DiaryController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access, ClassDiary $diary): View
    {
        $link = $access->link($request->user(), $student) ?? abort(404);
        abort_unless($link->can_view_academic, 403);

        return view('diary.list', [
            'title' => __('Class diary of :name', ['name' => $student->first_name]),
            'back' => [route('family.show', $student), $student->fullName()],
            'entries' => $diary->forStudent($student),
        ]);
    }
}
