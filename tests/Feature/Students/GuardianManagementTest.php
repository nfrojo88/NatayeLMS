<?php

namespace Tests\Feature\Students;

use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GuardianManagementTest extends TestCase
{
    private School $school;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->school = School::factory()->create();
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
    }

    private function addGuardian(Student $student, array $data = []): StudentGuardian
    {
        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/guardians", $data + ['full_name' => 'Meron Tesfaye', 'relationship' => 'Mother', 'email' => 'meron@example.com'])
            ->assertSessionHasNoErrors();
        $this->inSchool($this->school);

        return StudentGuardian::latest('id')->firstOrFail();
    }

    public function test_the_list_finds_and_filters_guardians(): void
    {
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();
        $this->addGuardian($first);
        $this->addGuardian($second, ['full_name' => 'Abebe Kebede', 'email' => null, 'phone' => '+251911000000', 'relationship' => 'Father']);

        $this->actingInSchool($this->registrar, $this->school)->get('/guardians')
            ->assertOk()->assertSee('Meron Tesfaye')->assertSee('Abebe Kebede');
        $this->actingInSchool($this->registrar, $this->school)->get('/guardians?status=no_email')
            ->assertOk()->assertSee('Abebe Kebede')->assertDontSee('Meron Tesfaye');
        $this->actingInSchool($this->registrar, $this->school)->get('/guardians?q='.urlencode($first->last_name))
            ->assertOk()->assertSee('Meron Tesfaye');
        $this->actingInSchool($this->registrar, $this->school)->get('/guardians?q=nobody-like-this')
            ->assertOk()->assertDontSee('Meron Tesfaye');
    }

    public function test_many_links_are_verified_at_once_and_guardians_with_email_invited(): void
    {
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();
        $a = $this->addGuardian($first);
        $b = $this->addGuardian($second, ['full_name' => 'Abebe Kebede', 'email' => null, 'phone' => '+251911000000', 'relationship' => 'Father']);

        $this->actingInSchool($this->registrar, $this->school)
            ->post('/guardians/verify', ['link_ids' => [$a->id, $b->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '2 links verified; 1 guardians with an email were invited.');

        $this->inSchool($this->school);
        $this->assertTrue($a->fresh()->isVerified());
        $this->assertTrue($b->fresh()->isVerified());
        $this->assertNotNull($a->guardian->fresh()->user_id);
        $this->assertSame('invited', $a->guardian->fresh()->portalStatus());
        $this->assertSame('no_email', $b->guardian->fresh()->portalStatus());
    }

    public function test_adding_an_email_later_invites_a_verified_guardian(): void
    {
        $this->inSchool($this->school);
        $student = Student::factory()->create();
        $link = $this->addGuardian($student, ['email' => null, 'phone' => '+251911000000']);
        $this->actingInSchool($this->registrar, $this->school)->post("/students/{$student->id}/guardians/{$link->id}/verify");

        $this->actingInSchool($this->registrar, $this->school)
            ->put("/guardians/{$link->guardian_id}", ['full_name' => 'Meron T.', 'phone' => '+251911000000', 'email' => 'New@Example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Details saved. Meron T. was invited to the parent portal.');

        $this->inSchool($this->school);
        $guardian = Guardian::findOrFail($link->guardian_id);
        $this->assertSame('new@example.com', $guardian->email);
        $parent = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame($parent->id, $guardian->user_id);
        $this->assertTrue($this->membershipOf($parent, $this->school)->hasRole(SystemRoles::PARENT));

        // Once there is an account, the email is not changed here.
        $this->actingInSchool($this->registrar, $this->school)
            ->put("/guardians/{$guardian->id}", ['full_name' => 'Meron T.', 'phone' => '+251911000000', 'email' => 'other@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $guardian->fresh()->email);
    }

    public function test_a_guardian_keeps_a_phone_or_email(): void
    {
        $this->inSchool($this->school);
        $link = $this->addGuardian(Student::factory()->create(), ['email' => null, 'phone' => '+251911000000']);

        $this->actingInSchool($this->registrar, $this->school)
            ->put("/guardians/{$link->guardian_id}", ['full_name' => 'Meron', 'phone' => '', 'email' => ''])
            ->assertSessionHasErrors('phone');
    }

    public function test_link_settings_and_only_one_primary_contact(): void
    {
        $this->inSchool($this->school);
        $student = Student::factory()->create();
        $mother = $this->addGuardian($student, ['is_primary' => 1]);
        $father = $this->addGuardian($student, ['full_name' => 'Abebe Kebede', 'email' => 'abebe@example.com', 'relationship' => 'Father']);

        $this->actingInSchool($this->registrar, $this->school)
            ->get("/guardians/{$father->guardian_id}")->assertOk()->assertSee($student->fullName());

        $this->actingInSchool($this->registrar, $this->school)
            ->put("/guardians/{$father->guardian_id}/links/{$father->id}", [
                'relationship' => 'Uncle', 'is_primary' => '1', 'can_pick_up' => '0',
                'can_view_academic' => '0', 'can_receive_notifications' => '1',
            ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $father->refresh();
        $this->assertSame('Uncle', $father->relationship);
        $this->assertTrue($father->is_primary);
        $this->assertFalse($father->can_pick_up);
        $this->assertFalse($father->can_view_academic);
        $this->assertFalse($mother->fresh()->is_primary);

        // A link must belong to the guardian in the address.
        $this->actingInSchool($this->registrar, $this->school)
            ->put("/guardians/{$mother->guardian_id}/links/{$father->id}", ['relationship' => 'X'])
            ->assertNotFound();
    }

    public function test_teachers_cannot_manage_guardians_and_other_schools_are_hidden(): void
    {
        $this->inSchool($this->school);
        $link = $this->addGuardian(Student::factory()->create());
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($teacher, $this->school)->get('/guardians')->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->get("/guardians/{$link->guardian_id}")->assertForbidden();

        $other = School::factory()->create();
        $otherRegistrar = $this->memberOf($other, SystemRoles::REGISTRAR);
        $this->actingInSchool($otherRegistrar, $other)->get("/guardians/{$link->guardian_id}")->assertNotFound();
        $this->actingInSchool($otherRegistrar, $other)->post('/guardians/verify', ['link_ids' => [$link->id]])->assertSessionHasErrors('link_ids.0');
        $this->inSchool($this->school);
        $this->assertFalse($link->fresh()->isVerified());
    }
}
