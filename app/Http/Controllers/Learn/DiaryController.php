<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Access\SystemRoles;
use App\Domains\Learning\ClassDiary;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * The class diary of the student's own classes (Decision #92).
 */
class DiaryController extends Controller
{
    public function __invoke(CurrentSchool $currentSchool, ClassDiary $diary): View
    {
        $membership = $currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);
        $student = Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));

        return view('diary.list', [
            'title' => __('Class diary'),
            'back' => null,
            'entries' => $diary->forStudent($student),
        ]);
    }
}
