<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Notes from teachers shared with the student and family (Decision #101).
 */
class BehaviourController extends Controller
{
    public function __invoke(CurrentSchool $currentSchool): View
    {
        $membership = $currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);
        $student = Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));

        return view('behaviour.list', [
            'title' => __('Notes from teachers'),
            'back' => null,
            'notes' => BehaviourNote::sharedFor($student)->paginate(30),
        ]);
    }
}
