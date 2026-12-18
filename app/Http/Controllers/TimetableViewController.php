<?php

namespace App\Http\Controllers;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Access\SystemRoles;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Cover;
use App\Domains\Timetable\WeekTimetable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only weekly timetables (Decision #77): a student's own section, a
 * teacher's own periods, and each verified child for a guardian.
 */
class TimetableViewController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly WeekTimetable $timetable,
        private readonly Cover $cover,
    ) {}

    public function mine(): View
    {
        $membership = $this->currentSchool->membership();
        $school = $this->currentSchool->require();

        if ($membership->hasRole(SystemRoles::STUDENT)) {
            $student = Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
            $entries = $this->timetable->forStudent($student);
            $perspective = 'student';
        } else {
            $year = AcademicYear::where('is_current', true)->first();
            $entries = $this->timetable->forTeacher($membership->id, $year?->id);
            $perspective = 'teacher';
        }

        // Cover lessons and days away (Decision #102).
        $days = $perspective === 'teacher'
            ? $this->cover->annotateTeacherWeek($this->timetable->week($school, $entries), $membership->id)
            : $this->cover->annotateClassWeek($this->timetable->week($school, $entries));

        return view('timetable.show', [
            'title' => __('My timetable'),
            'perspective' => $perspective,
            'days' => $days,
            'empty' => $entries->isEmpty() && collect($days)->every(fn (array $day) => ($day['covers'] ?? collect())->isEmpty()),
            'back' => null,
        ]);
    }

    public function child(Request $request, Student $student, GuardianAccess $access): View
    {
        $access->link($request->user(), $student) ?? abort(404);
        $entries = $this->timetable->forStudent($student);

        return view('timetable.show', [
            'title' => __('Timetable · :name', ['name' => $student->fullName()]),
            'perspective' => 'student',
            'days' => $this->cover->annotateClassWeek($this->timetable->week($this->currentSchool->require(), $entries)),
            'empty' => $entries->isEmpty(),
            'back' => [route('family.show', $student), $student->fullName()],
        ]);
    }
}
