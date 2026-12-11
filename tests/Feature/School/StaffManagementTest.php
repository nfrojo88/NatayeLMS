<?php

namespace Tests\Feature\School;

use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
    }

    public function test_school_admin_sees_staff_list(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($this->admin, $this->school)->get('/staff')
            ->assertOk()
            ->assertSee($teacher->email);
    }

    public function test_staff_list_does_not_show_other_schools_staff(): void
    {
        $otherSchool = School::factory()->create();
        $outsider = $this->memberOf($otherSchool, SystemRoles::TEACHER);

        $this->actingInSchool($this->admin, $this->school)->get('/staff')
            ->assertOk()
            ->assertDontSee($outsider->email);
    }

    public function test_school_admin_invites_a_new_teacher(): void
    {
        Notification::fake();

        $this->actingInSchool($this->admin, $this->school)->post('/staff', [
            'name' => 'Abebe Kebede',
            'email' => 'abebe@example.com',
            'roles' => [SystemRoles::TEACHER],
        ])->assertRedirect(route('school.staff.index'));

        $teacher = User::where('email', 'abebe@example.com')->firstOrFail();
        $membership = $this->membershipOf($teacher, $this->school);
        $this->assertSame(MembershipStatus::Invited, $membership->membership_status);
        $this->assertSame([SystemRoles::TEACHER], $membership->roles->pluck('code')->all());
        Notification::assertSentTo($teacher, SchoolInvitation::class);
        $this->assertTrue(AuditLog::where('action', 'membership.roles_assigned')->where('school_id', $this->school->id)->exists());
    }

    public function test_inviting_an_existing_account_activates_the_membership_directly(): void
    {
        Notification::fake();
        $existing = User::factory()->create();

        $this->actingInSchool($this->admin, $this->school)->post('/staff', [
            'name' => $existing->name,
            'email' => $existing->email,
            'roles' => [SystemRoles::REGISTRAR],
        ]);

        $this->assertSame(MembershipStatus::Active, $this->membershipOf($existing, $this->school)->membership_status);
    }

    public function test_the_same_person_cannot_be_invited_twice(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($this->admin, $this->school)->post('/staff', [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'roles' => [SystemRoles::TEACHER],
        ])->assertSessionHasErrors('email');
    }

    public function test_student_and_parent_roles_cannot_be_given_from_staff_screen(): void
    {
        $this->actingInSchool($this->admin, $this->school)->post('/staff', [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'roles' => [SystemRoles::PARENT],
        ])->assertSessionHasErrors('roles.0');
    }

    public function test_teacher_cannot_view_or_invite_staff(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($teacher, $this->school)->get('/staff')->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->post('/staff', [
            'name' => 'X', 'email' => 'x@example.com', 'roles' => [SystemRoles::TEACHER],
        ])->assertForbidden();
    }

    public function test_registrar_can_view_but_not_invite_staff(): void
    {
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);

        $this->actingInSchool($registrar, $this->school)->get('/staff')->assertOk();
        $this->actingInSchool($registrar, $this->school)->get('/staff/invite')->assertForbidden();
    }

    public function test_school_admin_changes_roles_and_it_is_audited(): void
    {
        $member = $this->memberOf($this->school, SystemRoles::TEACHER);
        $membership = $this->membershipOf($member, $this->school);

        $this->actingInSchool($this->admin, $this->school)
            ->put("/staff/{$membership->id}", ['roles' => [SystemRoles::TEACHER, SystemRoles::ACADEMIC_DIRECTOR]])
            ->assertRedirect(route('school.staff.index'));

        $this->assertEqualsCanonicalizing(
            [SystemRoles::TEACHER, SystemRoles::ACADEMIC_DIRECTOR],
            $membership->roles()->pluck('code')->all(),
        );

        $log = AuditLog::where('action', 'membership.roles_updated')->firstOrFail();
        $this->assertSame([SystemRoles::TEACHER], $log->old_values_json['roles']);
        $this->assertSame($this->admin->id, $log->actor_user_id);
    }

    public function test_another_schools_membership_cannot_be_edited(): void
    {
        $otherSchool = School::factory()->create();
        $outsider = $this->memberOf($otherSchool, SystemRoles::TEACHER);
        $foreign = $this->membershipOf($outsider, $otherSchool);

        $this->actingInSchool($this->admin, $this->school)->get("/staff/{$foreign->id}/edit")->assertNotFound();
        $this->actingInSchool($this->admin, $this->school)
            ->put("/staff/{$foreign->id}", ['roles' => [SystemRoles::SCHOOL_ADMIN]])
            ->assertNotFound();
        $this->actingInSchool($this->admin, $this->school)->post("/staff/{$foreign->id}/suspend")->assertNotFound();

        $this->assertSame([SystemRoles::TEACHER], $foreign->roles()->pluck('code')->all());
    }

    public function test_the_last_school_admin_cannot_lose_the_role(): void
    {
        $membership = $this->membershipOf($this->admin, $this->school);

        $this->actingInSchool($this->admin, $this->school)
            ->put("/staff/{$membership->id}", ['roles' => [SystemRoles::TEACHER]])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($membership->hasRole(SystemRoles::SCHOOL_ADMIN));
    }

    public function test_suspend_and_restore_a_staff_member(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $membership = $this->membershipOf($teacher, $this->school);

        $this->actingInSchool($this->admin, $this->school)->post("/staff/{$membership->id}/suspend")->assertRedirect();
        $this->assertSame(MembershipStatus::Suspended, $membership->fresh()->membership_status);
        $this->actingInSchool($teacher, $this->school)->get('/dashboard')->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)->post("/staff/{$membership->id}/reactivate");
        $this->assertSame(MembershipStatus::Active, $membership->fresh()->membership_status);
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $membership = $this->membershipOf($this->admin, $this->school);

        $this->actingInSchool($this->admin, $this->school)->post("/staff/{$membership->id}/suspend")
            ->assertSessionHasErrors('membership');
        $this->assertSame(MembershipStatus::Active, $membership->fresh()->membership_status);
    }
}
