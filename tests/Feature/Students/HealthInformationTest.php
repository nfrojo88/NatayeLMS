<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class HealthInformationTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private User $otherTeacher;

    private ClassOffering $maths;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00');
        $this->school = School::factory()->create(['timezone' => 'UTC']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->otherTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->maths = $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->student = $this->enrolledStudent($this->school, $section);

        $this->parent = User::factory()->create(['name' => 'Tigist Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function parentSaves(array $data)
    {
        return $this->actingInSchool($this->parent, $this->school)->put("/family/{$this->student->id}/health", $data);
    }

    public function test_parent_records_and_teachers_see_it(): void
    {
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertSee(route('family.health', $this->student), false);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/health")->assertOk()->assertSee('Allergies');

        $this->parentSaves(['allergies' => '  Peanuts: severe, carries an adrenaline pen ', 'emergency_plan' => 'Use the pen, then call the mother.', 'blood_group' => 'O+'])
            ->assertRedirect("/family/{$this->student->id}/health")
            ->assertSessionHas('status', 'Thank you. The school can now see the updated information.');

        $health = StudentHealth::withoutGlobalScopes()->sole();
        $this->assertSame('Peanuts: severe, carries an adrenaline pen', $health->allergies);
        $this->assertSame($this->parent->id, $health->updated_by_user_id);
        $this->assertTrue($health->hasAlert());

        // The class teacher sees a mark on the register and can read it; the read is audited.
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}/attendance?date=2026-12-10")
            ->assertOk()->assertSee(route('school.students.health', $this->student), false);
        $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->maths->id}/attendance", [
            'attendance_date' => '2026-12-10', 'action' => 'submit', 'marks' => [$this->student->id => ['status' => 'present']],
        ])->assertRedirect();
        $session = AttendanceSession::withoutGlobalScopes()->sole();
        $this->actingInSchool($this->teacher, $this->school)->get("/attendance/{$session->id}")
            ->assertOk()->assertSee(route('school.students.health', $this->student), false);
        $this->actingInSchool($this->teacher, $this->school)->get("/students/{$this->student->id}/health")
            ->assertOk()->assertSee('Peanuts: severe')->assertSee('Last changed Dec 10, 2026 by Tigist Parent')->assertDontSee(route('school.students.health.update', $this->student), false);
        $this->assertTrue(AuditLog::withoutGlobalScopes()->where('action', 'viewed')->where('entity_id', $this->student->id)->exists());

        // A teacher of another section may not; nor a parent of another child.
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/students/{$this->student->id}/health")->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->put("/students/{$this->student->id}/health", ['allergies' => 'x'])->assertForbidden();
        $stranger = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/health")->assertNotFound();
    }

    public function test_registrar_edits_and_empty_form_removes(): void
    {
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get("/students/{$this->student->id}")
            ->assertSee(route('school.students.health', $this->student), false);
        $this->actingInSchool($registrar, $this->school)->put("/students/{$this->student->id}/health", ['medications' => 'Inhaler before sport'])
            ->assertSessionHas('status', 'Health information saved.');
        $this->assertFalse(StudentHealth::withoutGlobalScopes()->sole()->hasAlert());

        // No mark on the register when there is no allergy or condition.
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}/attendance?date=2026-12-10")
            ->assertDontSee(route('school.students.health', $this->student), false);

        $this->actingInSchool($registrar, $this->school)->put("/students/{$this->student->id}/health", ['medications' => 'Inhaler before sport'])
            ->assertSessionHas('status', 'Nothing changed.');
        $this->parentSaves(['blood_group' => 'Z'])->assertSessionHasErrors('blood_group');
        $this->parentSaves(['allergies' => str_repeat('a', 1001)])->assertSessionHasErrors('allergies');

        $this->parentSaves([])->assertRedirect();
        $this->assertSame(0, StudentHealth::withoutGlobalScopes()->count());
    }
}
