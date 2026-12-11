<?php

namespace Tests\Concerns;

use App\Domains\Academics\Actions\ApplyStructureTemplate;
use App\Domains\Academics\Actions\EnrollStudent;
use App\Domains\Academics\Actions\SetCurrentAcademicYear;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;

trait BuildsAcademics
{
    protected function currentYear(School $school, string $name = '2026/27', string $start = '2026-09-01', string $end = '2027-07-15'): AcademicYear
    {
        return app(CurrentSchool::class)->run($school, function () use ($school, $name, $start, $end) {
            app(ApplyStructureTemplate::class)->handle($school);
            $year = AcademicYear::create(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
            app(SetCurrentAcademicYear::class)->handle($year);

            return $year->refresh();
        });
    }

    protected function section(School $school, AcademicYear $year, int $gradeNumber = 1, string $name = 'A', ?int $capacity = null): Section
    {
        return app(CurrentSchool::class)->run($school, fn () => Section::create([
            'academic_year_id' => $year->id,
            'grade_id' => Grade::where('grade_number', $gradeNumber)->firstOrFail()->id,
            'name' => $name,
            'capacity' => $capacity,
        ]));
    }

    protected function subject(School $school, string $name = 'Mathematics', string $code = 'MATH'): Subject
    {
        return app(CurrentSchool::class)->run($school, fn () => Subject::create(['name' => $name, 'code' => $code]));
    }

    /**
     * An active student enrolled in the section, optionally with a student
     * account (the given user gets the student role).
     */
    protected function enrolledStudent(School $school, Section $section, ?User $user = null): Student
    {
        if ($user !== null) {
            $this->memberOf($school, SystemRoles::STUDENT, $user);
        }

        return app(CurrentSchool::class)->run($school, function () use ($section, $user) {
            $student = Student::factory()->create(['user_id' => $user?->id]);
            app(EnrollStudent::class)->handle($student, $section);

            return $student->refresh();
        });
    }

    protected function offering(School $school, Section $section, Subject $subject, ?int $teacherMembershipId = null): ClassOffering
    {
        return app(CurrentSchool::class)->run($school, fn () => ClassOffering::create([
            'academic_year_id' => $section->academic_year_id,
            'grade_id' => $section->grade_id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_membership_id' => $teacherMembershipId,
        ]));
    }
}
