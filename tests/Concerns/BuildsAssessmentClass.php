<?php

namespace Tests\Concerns;

use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Term;
use App\Domains\Access\SystemRoles;
use App\Domains\Grading\Actions\ApplyGradingTemplate;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * A school with a teacher's class of two student accounts, a term and the
 * default grading scale.
 */
trait BuildsAssessmentClass
{
    use BuildsAcademics;

    protected School $school;

    protected User $admin;

    protected User $teacher;

    protected User $otherTeacher;

    protected User $studentUser;

    protected Student $student;

    protected Student $classmate;

    protected AcademicYear $year;

    protected Term $term;

    protected Section $section;

    protected ClassOffering $offering;

    protected function buildClass(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $this->school = School::factory()->create(['timezone' => 'UTC']);
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->otherTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->year = $this->currentYear($this->school);
        $this->term = app(CurrentSchool::class)->run($this->school, fn () => app(CreateTerm::class)
            ->handle($this->year, 'Semester 1', Carbon::parse('2026-09-01'), Carbon::parse('2027-01-31')));
        $this->section = $this->section($this->school, $this->year);
        $this->offering = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->studentUser = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $this->section, $this->studentUser);
        $this->classmate = $this->enrolledStudent($this->school, $this->section, User::factory()->create());
        app(ApplyGradingTemplate::class)->handle($this->school);
    }
}
