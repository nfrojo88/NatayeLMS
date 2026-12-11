<?php

namespace Tests\Feature\Academics;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\EducationLevel;
use App\Domains\Academics\Models\Grade;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\QueryException;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AcademicYearTest extends TestCase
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

    public function test_admin_creates_a_year_and_makes_it_current(): void
    {
        $this->actingInSchool($this->admin, $this->school)
            ->post('/academics/years', ['name' => '2026/27', 'start_date' => '2026-09-01', 'end_date' => '2027-07-15'])
            ->assertRedirect();

        $this->inSchool($this->school);
        $year = AcademicYear::firstOrFail();
        $this->assertFalse($year->is_current);

        $this->actingInSchool($this->admin, $this->school)->post("/academics/years/{$year->id}/current")->assertRedirect();
        $this->assertTrue($year->fresh()->is_current);
        $this->assertSame('active', $year->fresh()->status->value);
    }

    public function test_only_one_year_is_current(): void
    {
        $first = $this->currentYear($this->school, '2025/26', '2025-09-01', '2026-07-15');
        $this->inSchool($this->school);
        $second = AcademicYear::create(['name' => '2026/27', 'start_date' => '2026-09-01', 'end_date' => '2027-07-15']);

        $this->actingInSchool($this->admin, $this->school)->post("/academics/years/{$second->id}/current");

        $this->assertFalse($first->fresh()->is_current);
        $this->assertTrue($second->fresh()->is_current);
    }

    public function test_database_refuses_two_current_years(): void
    {
        $this->currentYear($this->school);
        $this->inSchool($this->school);

        $this->expectException(QueryException::class);
        AcademicYear::create(['name' => 'Other', 'start_date' => '2028-09-01', 'end_date' => '2029-07-01', 'is_current' => true]);
    }

    public function test_overlapping_years_are_refused(): void
    {
        $this->currentYear($this->school);

        $this->actingInSchool($this->admin, $this->school)
            ->post('/academics/years', ['name' => 'Overlap', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31'])
            ->assertSessionHasErrors('start_date');
    }

    public function test_terms_must_fit_the_year_and_not_overlap(): void
    {
        $year = $this->currentYear($this->school);
        $url = "/academics/years/{$year->id}/terms";

        $this->actingInSchool($this->admin, $this->school)
            ->post($url, ['name' => 'Semester 1', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31'])
            ->assertSessionHasNoErrors();

        $this->actingInSchool($this->admin, $this->school)
            ->post($url, ['name' => 'Too late', 'start_date' => '2027-06-01', 'end_date' => '2027-08-30'])
            ->assertSessionHasErrors('start_date');

        $this->actingInSchool($this->admin, $this->school)
            ->post($url, ['name' => 'Overlap', 'start_date' => '2027-01-15', 'end_date' => '2027-03-01'])
            ->assertSessionHasErrors('start_date');

        $this->assertSame(1, $year->terms()->count());
    }

    public function test_new_school_gets_the_editable_grade_template_once(): void
    {
        $this->currentYear($this->school);
        $this->inSchool($this->school);

        $this->assertSame(['PRI', 'SEC'], EducationLevel::orderBy('sequence')->pluck('code')->all());
        $this->assertSame(12, Grade::count());

        $this->actingInSchool($this->admin, $this->school)->post('/academics/structure/template')->assertSessionHasErrors('template');
        $this->assertSame(12, Grade::count());
    }

    public function test_grades_can_be_renamed_and_added(): void
    {
        $this->currentYear($this->school);
        $this->inSchool($this->school);
        $grade = Grade::where('grade_number', 1)->first();
        $level = EducationLevel::where('code', 'PRI')->first();

        $this->actingInSchool($this->admin, $this->school)->put("/academics/structure/grades/{$grade->id}", ['name' => 'Class One']);
        $this->assertSame('Class One', $grade->fresh()->name);

        $this->actingInSchool($this->admin, $this->school)
            ->post('/academics/structure/grades', ['education_level_id' => $level->id, 'name' => 'KG'])
            ->assertSessionHasNoErrors();
        $this->assertSame(13, Grade::count());
    }

    public function test_teacher_can_view_but_not_change_academics(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($teacher, $this->school)->get('/academics/years')->assertOk();
        $this->actingInSchool($teacher, $this->school)
            ->post('/academics/years', ['name' => 'X', 'start_date' => '2030-01-01', 'end_date' => '2030-12-01'])
            ->assertForbidden();
    }

    public function test_pages_render(): void
    {
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->subject($this->school);

        foreach (['/academics/years', "/academics/years/{$year->id}", '/academics/structure', '/academics/subjects', "/academics/sections/{$section->id}", "/timetable/sections/{$section->id}"] as $url) {
            $this->actingInSchool($this->admin, $this->school)->get($url)->assertOk();
        }
    }
}
