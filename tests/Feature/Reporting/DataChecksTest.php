<?php

namespace Tests\Feature\Reporting;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class DataChecksTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
    }

    private function inSchoolDo(callable $callback): mixed
    {
        return app(CurrentSchool::class)->run($this->school, $callback);
    }

    private function check(string $key, ?User $user = null): ?array
    {
        $checks = $this->actingInSchool($user ?? $this->admin, $this->school)->get('/data-checks')->assertOk()->viewData('checks');

        return collect($checks)->firstWhere('key', $key);
    }

    public function test_a_school_without_a_current_year_is_told_first(): void
    {
        $this->assertSame(1, $this->check('no_current_year')['count']);
        $this->assertNull($this->check('classes_without_teacher'));

        $this->actingInSchool($this->admin, $this->school)->get('/dashboard')
            ->assertSee(route('school.data-checks'), false);
    }

    public function test_finds_gaps_in_students_guardians_classes_and_timetables(): void
    {
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $enrolled = $this->enrolledStudent($this->school, $section);
        $this->enrolledStudent($this->school, $section);
        // The capacity was lowered after enrolment.
        $this->inSchoolDo(fn () => $section->update(['capacity' => 1]));
        $loose = $this->inSchoolDo(fn () => Student::factory()->active()->create(['first_name' => 'Loose', 'last_name' => 'Student']));
        $this->offering($this->school, $section, $this->subject($this->school));
        $this->inSchoolDo(fn () => app(LinkGuardian::class)->handle($enrolled, ['full_name' => 'Phone Only', 'relationship' => 'Father', 'phone' => '+251911000000']));

        $this->assertSame(1, $this->check('students_without_section')['count']);
        $this->assertSame('Loose Student · '.$loose->admission_number, $this->check('students_without_section')['items'][0]['label']);
        $this->assertSame(3, $this->check('students_without_guardian')['count']);
        $this->assertSame(1, $this->check('links_waiting')['count']);
        $this->assertSame(1, $this->check('classes_without_teacher')['count']);
        $this->assertSame(1, $this->check('sections_without_timetable')['count']);
        $this->assertSame(1, $this->check('sections_over_capacity')['count']);
        $this->assertSame(1, $this->check('no_terms')['count']);

        // Verifying the link moves the guardian from "waiting" to "no email".
        $this->inSchoolDo(fn () => StudentGuardian::query()->update(['verified_at' => now()]));
        $this->assertSame(0, $this->check('links_waiting')['count']);
        $this->assertSame(2, $this->check('students_without_guardian')['count']);
        $this->assertSame(1, $this->check('guardians_without_email')['count']);

        // A timetable clears the section.
        $offering = $this->inSchoolDo(fn () => $section->offerings()->firstOrFail());
        $this->inSchoolDo(fn () => app(AddTimetableEntry::class)->handle($offering, 1, '08:00', '08:40', null));
        $this->assertSame(0, $this->check('sections_without_timetable')['count']);
    }

    public function test_each_role_sees_only_the_checks_it_can_fix(): void
    {
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $keys = collect($this->actingInSchool($registrar, $this->school)->get('/data-checks')->assertOk()->viewData('checks'))->pluck('key');

        $this->assertTrue($keys->contains('students_without_section'));
        $this->assertTrue($keys->contains('links_waiting'));
        $this->assertFalse($keys->contains('classes_without_teacher'));
        $this->assertFalse($keys->contains('no_current_year'));

        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($teacher, $this->school)->get('/data-checks')->assertForbidden();
        $this->actingInSchool($parent, $this->school)->get('/data-checks')->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->get('/dashboard')->assertDontSee(route('school.data-checks'), false);
    }

    public function test_checks_count_only_the_current_school(): void
    {
        $this->currentYear($this->school);
        $other = School::factory()->create();
        app(CurrentSchool::class)->run($other, fn () => Student::factory()->active()->count(3)->create());

        $this->assertSame(0, $this->check('students_without_section')['count']);
    }
}
