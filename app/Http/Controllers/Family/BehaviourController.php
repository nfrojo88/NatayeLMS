<?php

namespace App\Http\Controllers\Family;

use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notes from teachers that were shared with the family (Decision #101).
 * Every verified guardian link sees them, as with attendance.
 */
class BehaviourController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access): View
    {
        $access->link($request->user(), $student) ?? abort(404);

        return view('behaviour.list', [
            'title' => __('Notes from teachers about :name', ['name' => $student->first_name]),
            'back' => [route('family.show', $student), $student->fullName()],
            'notes' => BehaviourNote::sharedFor($student)->paginate(30),
        ]);
    }
}
