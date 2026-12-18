<?php

namespace App\Http\Controllers\Family;

use App\Domains\Activities\Clubs;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The clubs a child belongs to, with recent notices (Decision #107).
 */
class ClubController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access, Clubs $clubs): View
    {
        $access->link($request->user(), $student) ?? abort(404);

        return view('clubs.student', [
            'title' => __('Clubs · :name', ['name' => $student->first_name]),
            'back' => [route('family.show', $student), $student->fullName()],
            'mine' => $clubs->forStudent($student),
            'others' => null,
            'canJoinMore' => false,
        ]);
    }
}
