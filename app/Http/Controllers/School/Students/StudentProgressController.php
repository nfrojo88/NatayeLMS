<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\People\Models\Student;
use App\Domains\Reporting\StudentProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The progress report for staff, to prepare a parent meeting or follow a
 * student up (Decision #122): the office and academic leaders, the class
 * teacher and the student's own teachers.
 */
class StudentProgressController extends Controller
{
    public function show(Request $request, Student $student, CurrentSchool $currentSchool, StudentProgress $progress): View
    {
        $this->ensureCanSee($request, $student, $currentSchool);
        $school = $currentSchool->require();

        return view('school.students.progress', [
            'student' => $student,
            'school' => $school,
            'report' => $progress->build($student, $school, $request->integer('term') ?: null),
            'termUrl' => fn (Term $term) => route('school.students.progress', ['student' => $student, 'term' => $term->id]),
            'printUrl' => route('school.students.progress.print', ['student' => $student, 'term' => $request->integer('term') ?: null]),
        ]);
    }

    public function print(Request $request, Student $student, CurrentSchool $currentSchool, StudentProgress $progress): View
    {
        $this->ensureCanSee($request, $student, $currentSchool);
        $school = $currentSchool->require();

        return view('progress.print', [
            'student' => $student,
            'school' => $school,
            'report' => $progress->build($student, $school, $request->integer('term') ?: null),
            'back' => route('school.students.progress', ['student' => $student, 'term' => $request->integer('term') ?: null]),
        ]);
    }

    public static function canSee(Request $request, Student $student, CurrentSchool $currentSchool): bool
    {
        $user = $request->user();
        if ($user->can('students.manage') || $user->can('academics.manage')) {
            return true;
        }

        $membership = $currentSchool->membership();
        $sections = Enrollment::where('student_id', $student->id)->where('status', EnrollmentStatus::Active)->pluck('section_id');

        return $membership !== null && $sections->isNotEmpty() && (
            Section::whereIn('id', $sections)->where('homeroom_membership_id', $membership->id)->exists()
            || ClassOffering::whereIn('section_id', $sections)->where('teacher_membership_id', $membership->id)->exists()
        );
    }

    private function ensureCanSee(Request $request, Student $student, CurrentSchool $currentSchool): void
    {
        abort_unless(self::canSee($request, $student, $currentSchool), 403);
    }
}
