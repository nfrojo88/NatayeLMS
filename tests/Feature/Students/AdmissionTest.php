<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Actions\EnrollStudent;
use App\Domains\Academics\Enums\AcademicYearStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AdmissionTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
    }

    public function test_registrar_admits_enrolls_links_guardian_and_invites_student(): void
    {
        Notification::fake();
        $section = $this->section($this->school, $this->currentYear($this->school));

        $this->actingInSchool($this->registrar, $this->school)->post('/students', [
            'admission_number' => '2026-001',
            'first_name' => 'Abel',
            'last_name' => 'Tesfaye',
            'date_of_birth' => '2019-03-04',
            'section_id' => $section->id,
            'student_email' => 'abel@example.com',
            'guardian_name' => 'Meron Tesfaye',
            'guardian_relationship' => 'Mother',
            'guardian_phone' => '+251911000000',
        ])->assertRedirect();

        $this->inSchool($this->school);
        $student = Student::with(['activeEnrollment', 'guardianLinks', 'statusChanges'])->firstOrFail();

        $this->assertSame(StudentStatus::Active, $student->status);
        $this->assertSame($section->id, $student->activeEnrollment->section_id);
        $this->assertCount(1, $student->guardianLinks);
        $this->assertFalse($student->guardianLinks->first()->isVerified());
        $this->assertSame(['active', 'applicant'], $student->statusChanges->pluck('to_status')->map->value->all());

        $user = User::where('email', 'abel@example.com')->firstOrFail();
        $this->assertSame($user->id, $student->user_id);
        $this->assertTrue($this->membershipOf($user, $this->school)->hasRole(SystemRoles::STUDENT));
        Notification::assertSentTo($user, SchoolInvitation::class);
    }

    public function test_admission_number_is_unique_per_school_only(): void
    {
        $this->inSchool($this->school);
        Student::factory()->create(['admission_number' => 'A-1']);

        $this->actingInSchool($this->registrar, $this->school)
            ->post('/students', ['admission_number' => 'A-1', 'first_name' => 'X', 'last_name' => 'Y'])
            ->assertSessionHasErrors('admission_number');

        $other = School::factory()->create();
        $otherRegistrar = $this->memberOf($other, SystemRoles::REGISTRAR);
        $this->actingInSchool($otherRegistrar, $other)
            ->post('/students', ['admission_number' => 'A-1', 'first_name' => 'X', 'last_name' => 'Y'])
            ->assertSessionHasNoErrors();
    }

    public function test_a_student_has_only_one_active_enrollment_per_year(): void
    {
        $year = $this->currentYear($this->school);
        $sectionA = $this->section($this->school, $year, 1, 'A');
        $sectionB = $this->section($this->school, $year, 1, 'B');
        $this->inSchool($this->school);
        $student = Student::factory()->create();

        app(EnrollStudent::class)->handle($student, $sectionA);

        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/enrollments", ['section_id' => $sectionB->id])
            ->assertSessionHasErrors('section_id');

        $this->assertSame(1, Enrollment::count());
    }

    public function test_database_also_refuses_a_second_active_enrollment(): void
    {
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->inSchool($this->school);
        $student = Student::factory()->active()->create();
        $row = ['student_id' => $student->id, 'academic_year_id' => $year->id, 'grade_id' => $section->grade_id, 'section_id' => $section->id, 'enrollment_date' => '2026-09-01', 'status' => 'active'];
        Enrollment::create($row);

        $this->expectException(QueryException::class);
        Enrollment::create($row);
    }

    public function test_full_sections_and_closed_years_refuse_enrollment(): void
    {
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year, 1, 'A', capacity: 1);
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();

        app(EnrollStudent::class)->handle($first, $section);

        try {
            app(EnrollStudent::class)->handle($second, $section);
            $this->fail('A full section accepted a student.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('full', $e->getMessage());
        }

        $year->update(['status' => AcademicYearStatus::Completed]);
        $this->expectException(ValidationException::class);
        app(EnrollStudent::class)->handle($second, $this->section($this->school, $year, 1, 'B'));
    }

    public function test_teacher_cannot_see_student_records(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($teacher, $this->school)->get('/students')->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->get('/students/admit')->assertForbidden();
    }

    public function test_other_schools_students_are_not_found(): void
    {
        $other = School::factory()->create();
        $this->inSchool($other);
        $foreign = Student::factory()->create(['last_name' => 'Zzforeignstudent']);

        $this->actingInSchool($this->registrar, $this->school)->get("/students/{$foreign->id}")->assertNotFound();
        $this->actingInSchool($this->registrar, $this->school)->get('/students')->assertOk()->assertDontSee($foreign->last_name);
    }

    public function test_student_pages_render(): void
    {
        $section = $this->section($this->school, $this->currentYear($this->school));
        $this->inSchool($this->school);
        $student = Student::factory()->create();
        app(EnrollStudent::class)->handle($student, $section);

        $this->actingInSchool($this->registrar, $this->school)->get('/students')->assertOk()->assertSee($student->last_name);
        $this->actingInSchool($this->registrar, $this->school)->get("/students/{$student->id}")->assertOk()->assertSee($student->admission_number);
        $this->actingInSchool($this->registrar, $this->school)->get("/students/{$student->id}/edit")->assertOk();
        $this->actingInSchool($this->registrar, $this->school)->get('/students/admit')->assertOk();
        $this->actingInSchool($this->registrar, $this->school)->get("/students/promote?from_section_id={$section->id}")->assertOk()->assertSee($student->first_name);
    }
}
