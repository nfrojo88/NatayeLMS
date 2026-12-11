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

class GuardianTest extends TestCase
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

    private function link(Student $student, array $data = []): void
    {
        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/guardians", $data + ['full_name' => 'Meron Tesfaye', 'relationship' => 'Mother', 'email' => 'meron@example.com'])
            ->assertSessionHasNoErrors();
    }

    public function test_one_parent_of_two_children_is_one_guardian_record(): void
    {
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();

        $this->link($first);
        $this->link($second, ['email' => 'MERON@example.com']);

        $this->inSchool($this->school);
        $this->assertSame(1, Guardian::count());
        $this->assertSame(2, StudentGuardian::count());
    }

    public function test_verifying_invites_the_guardian_to_the_parent_portal_once(): void
    {
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();
        $this->link($first);
        $this->link($second);
        $this->inSchool($this->school);
        $links = StudentGuardian::orderBy('id')->get();

        foreach ($links as $link) {
            $this->actingInSchool($this->registrar, $this->school)
                ->post("/students/{$link->student_id}/guardians/{$link->id}/verify")
                ->assertSessionHasNoErrors();
        }

        $this->inSchool($this->school);
        $this->assertTrue(StudentGuardian::get()->every->isVerified());
        $this->assertSame($this->registrar->id, StudentGuardian::first()->verified_by_user_id);

        $parent = User::where('email', 'meron@example.com')->firstOrFail();
        $membership = $this->membershipOf($parent, $this->school);
        $this->assertSame([SystemRoles::PARENT], $membership->roles->pluck('code')->all());
        $this->assertSame($parent->id, Guardian::first()->user_id);
    }

    public function test_guardian_without_email_is_verified_without_an_account(): void
    {
        $this->inSchool($this->school);
        $student = Student::factory()->create();
        $this->link($student, ['email' => null, 'phone' => '+251911111111']);
        $this->inSchool($this->school);
        $link = StudentGuardian::firstOrFail();

        $this->actingInSchool($this->registrar, $this->school)->post("/students/{$student->id}/guardians/{$link->id}/verify");

        $this->assertTrue($link->fresh()->isVerified());
        $this->assertNull(Guardian::first()->user_id);
    }

    public function test_a_guardian_needs_a_phone_or_email(): void
    {
        $this->inSchool($this->school);
        $student = Student::factory()->create();

        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$student->id}/guardians", ['full_name' => 'No Contact', 'relationship' => 'Uncle'])
            ->assertSessionHasErrors(['phone', 'email']);
    }

    public function test_a_link_of_another_student_cannot_be_verified_through_this_student(): void
    {
        $this->inSchool($this->school);
        [$first, $second] = Student::factory()->count(2)->create();
        $this->link($first);
        $this->inSchool($this->school);
        $link = StudentGuardian::firstOrFail();

        $this->actingInSchool($this->registrar, $this->school)
            ->post("/students/{$second->id}/guardians/{$link->id}/verify")
            ->assertNotFound();
        $this->assertFalse($link->fresh()->isVerified());
    }
}
