<?php

namespace Tests\Feature\Academics;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class OfferingTest extends TestCase
{
    use BuildsAcademics;

    public function test_admin_adds_a_subject_with_a_teacher_to_a_section(): void
    {
        $school = School::factory()->create();
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);
        $teacher = $this->memberOf($school, SystemRoles::TEACHER);
        $section = $this->section($school, $this->currentYear($school));
        $subject = $this->subject($school);
        $teacherMembership = $this->membershipOf($teacher, $school);

        $this->actingInSchool($admin, $school)
            ->post("/academics/sections/{$section->id}/offerings", ['subject_id' => $subject->id, 'teacher_membership_id' => $teacherMembership->id])
            ->assertSessionHasNoErrors();

        $this->inSchool($school);
        $offering = ClassOffering::firstOrFail();
        $this->assertSame($teacherMembership->id, $offering->teacher_membership_id);
        $this->assertSame($section->academic_year_id, $offering->academic_year_id);

        $this->actingInSchool($admin, $school)
            ->post("/academics/sections/{$section->id}/offerings", ['subject_id' => $subject->id])
            ->assertSessionHasErrors('subject_id');
    }

    public function test_only_teachers_can_be_assigned(): void
    {
        $school = School::factory()->create();
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);
        $registrar = $this->memberOf($school, SystemRoles::REGISTRAR);
        $section = $this->section($school, $this->currentYear($school));
        $subject = $this->subject($school);

        $this->actingInSchool($admin, $school)
            ->post("/academics/sections/{$section->id}/offerings", ['subject_id' => $subject->id, 'teacher_membership_id' => $this->membershipOf($registrar, $school)->id])
            ->assertSessionHasErrors('teacher_membership_id');
    }

    public function test_another_schools_records_cannot_be_used(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $admin = $this->memberOf($schoolA, SystemRoles::SCHOOL_ADMIN);
        $sectionA = $this->section($schoolA, $this->currentYear($schoolA));
        $sectionB = $this->section($schoolB, $this->currentYear($schoolB));
        $foreignSubject = $this->subject($schoolB);
        $foreignTeacher = $this->membershipOf($this->memberOf($schoolB, SystemRoles::TEACHER), $schoolB);

        $this->actingInSchool($admin, $schoolA)
            ->post("/academics/sections/{$sectionA->id}/offerings", ['subject_id' => $foreignSubject->id])
            ->assertSessionHasErrors('subject_id');

        $this->actingInSchool($admin, $schoolA)
            ->post("/academics/sections/{$sectionA->id}/offerings", ['subject_id' => $this->subject($schoolA)->id, 'teacher_membership_id' => $foreignTeacher->id])
            ->assertSessionHasErrors('teacher_membership_id');

        $this->actingInSchool($admin, $schoolA)->get("/academics/sections/{$sectionB->id}")->assertNotFound();
    }
}
