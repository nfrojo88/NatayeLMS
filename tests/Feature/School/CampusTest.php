<?php

namespace Tests\Feature\School;

use App\Domains\Tenancy\Models\Campus;
use App\Domains\Tenancy\Models\School;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class CampusTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        $this->school->update(['settings_json' => ['campuses_enabled' => true]]);
    }

    private function addCampus(string $name, string $code): Campus
    {
        $this->actingInSchool($this->admin, $this->school)->post('/school/campuses', ['name' => $name, 'code' => $code])
            ->assertSessionHasNoErrors();
        $this->inSchool($this->school);

        return Campus::where('code', $code)->firstOrFail();
    }

    public function test_admin_manages_campuses_and_places_students_and_staff(): void
    {
        $main = $this->addCampus('Main campus', 'MAIN');
        $bole = $this->addCampus('Bole branch', 'BOLE');

        // Codes are unique per school.
        $this->actingInSchool($this->admin, $this->school)->post('/school/campuses', ['name' => 'Again', 'code' => 'MAIN'])
            ->assertSessionHasErrors('code');

        $this->actingInSchool($this->admin, $this->school)->put("/students/{$this->student->id}", [
            'admission_number' => $this->student->admission_number, 'first_name' => $this->student->first_name,
            'last_name' => $this->student->last_name, 'campus_id' => $bole->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($bole->id, $this->student->refresh()->campus_id);

        $this->actingInSchool($this->admin, $this->school)->get("/students?campus_id={$bole->id}")
            ->assertOk()->assertSee($this->student->last_name)->assertDontSee($this->classmate->last_name);
        $this->actingInSchool($this->admin, $this->school)->get("/students/{$this->student->id}/edit")->assertSee('Bole branch');

        $teacherMembership = $this->membershipOf($this->teacher, $this->school);
        $this->actingInSchool($this->admin, $this->school)->put("/staff/{$teacherMembership->id}/profile", [
            'employment_status' => 'active', 'campus_id' => $main->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($main->id, $teacherMembership->refresh()->campus_id);

        // A campus in use cannot be removed, only made inactive; an unused one can.
        $this->actingInSchool($this->admin, $this->school)->delete("/school/campuses/{$bole->id}")->assertSessionHasErrors('campus');
        $this->actingInSchool($this->admin, $this->school)->put("/school/campuses/{$bole->id}", ['name' => 'Bole branch', 'code' => 'BOLE', 'status' => 'inactive'])
            ->assertSessionHasNoErrors();
        $unused = $this->addCampus('Old site', 'OLD');
        $this->actingInSchool($this->admin, $this->school)->delete("/school/campuses/{$unused->id}")->assertSessionHasNoErrors();
        $this->assertNull(Campus::find($unused->id));
    }

    public function test_campuses_of_another_school_cannot_be_used_and_teachers_cannot_manage(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/school/campuses')->assertForbidden();

        $other = School::factory()->create();
        $foreign = $this->inSchool($other)->run($other, fn () => Campus::create(['name' => 'Elsewhere', 'code' => 'X']));

        $this->actingInSchool($this->admin, $this->school)->put("/students/{$this->student->id}", [
            'admission_number' => $this->student->admission_number, 'first_name' => 'A', 'last_name' => 'B', 'campus_id' => $foreign->id,
        ])->assertSessionHasErrors('campus_id');
    }

    public function test_campus_choices_are_hidden_when_campuses_are_off(): void
    {
        $this->addCampus('Main campus', 'MAIN');
        $this->school->update(['settings_json' => ['campuses_enabled' => false]]);

        $this->actingInSchool($this->admin, $this->school)->get("/students/{$this->student->id}/edit")->assertOk()->assertDontSee('Main campus');
    }
}
