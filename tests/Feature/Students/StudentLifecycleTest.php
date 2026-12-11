<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Actions\EnrollStudent;
use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class StudentLifecycleTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $registrar;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->year = $this->currentYear($this->school);
    }

    private function enrolledStudent(Section $section): Student
    {
        $this->inSchool($this->school);
        $student = Student::factory()->create();
        app(EnrollStudent::class)->handle($student, $section);

        return $student->refresh();
    }

    public function test_move_within_the_same_grade_only(): void
    {
        $a = $this->section($this->school, $this->year, 1, 'A');
        $b = $this->section($this->school, $this->year, 1, 'B');
        $grade2 = $this->section($this->school, $this->year, 2, 'A');
        $student = $this->enrolledStudent($a);

        $this->actingInSchool($this->registrar, $this->school)->post("/students/{$student->id}/move", ['section_id' => $b->id])->assertSessionHasNoErrors();
        $this->inSchool($this->school);
        $this->assertSame($b->id, $student->activeEnrollment()->first()->section_id);

        $this->actingInSchool($this->registrar, $this->school)->post("/students/{$student->id}/move", ['section_id' => $grade2->id])->assertSessionHasErrors('section_id');
    }

    public function test_promotion_closes_this_year_and_enrolls_next_year(): void
    {
        $from = $this->section($this->school, $this->year, 1, 'A');
        $this->inSchool($this->school);
        $nextYear = AcademicYear::create(['name' => '2027/28', 'start_date' => '2027-09-01', 'end_date' => '2028-07-15']);
        $to = $this->section($this->school, $nextYear, 2, 'A');
        $student = $this->enrolledStudent($from);
        $stays = $this->enrolledStudent($from);

        $this->actingInSchool($this->registrar, $this->school)
            ->post('/students/promote', ['from_section_id' => $from->id, 'to_section_id' => $to->id, 'students' => [$student->id]])
            ->assertRedirect(route('school.academics.sections.show', $to->id));

        $this->inSchool($this->school);
        $this->assertSame(EnrollmentStatus::Completed, Enrollment::where('student_id', $student->id)->where('section_id', $from->id)->first()->status);
        $this->assertSame(EnrollmentStatus::Active, Enrollment::where('student_id', $student->id)->where('section_id', $to->id)->first()->status);
        $this->assertSame(EnrollmentStatus::Active, Enrollment::where('student_id', $stays->id)->first()->status);
    }

    public function test_promotion_into_an_earlier_year_is_refused(): void
    {
        $this->inSchool($this->school);
        $pastYear = AcademicYear::create(['name' => '2025/26', 'start_date' => '2025-09-01', 'end_date' => '2026-07-15']);
        $from = $this->section($this->school, $this->year, 1, 'A');
        $to = $this->section($this->school, $pastYear, 2, 'A');
        $student = $this->enrolledStudent($from);

        $this->actingInSchool($this->registrar, $this->school)
            ->post('/students/promote', ['from_section_id' => $from->id, 'to_section_id' => $to->id, 'students' => [$student->id]])
            ->assertSessionHasErrors('to_section_id');
    }

    public function test_withdrawal_closes_the_enrollment_and_keeps_history(): void
    {
        $section = $this->section($this->school, $this->year);
        $student = $this->enrolledStudent($section);

        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/leave", ['status' => 'withdrawn', 'reason' => 'Family moved', 'date' => '2026-11-01'])
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $student->refresh();
        $this->assertSame(StudentStatus::Withdrawn, $student->status);
        $enrollment = $student->enrollments()->first();
        $this->assertSame(EnrollmentStatus::Withdrawn, $enrollment->status);
        $this->assertSame('2026-11-01', $enrollment->exit_date->toDateString());
        $this->assertSame('Family moved', $student->statusChanges()->first()->reason);

        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/enrollments", ['section_id' => $section->id])
            ->assertSessionHasErrors('section_id');
    }
}
