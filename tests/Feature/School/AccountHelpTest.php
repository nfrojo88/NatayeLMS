<?php

namespace Tests\Feature\School;

use App\Domains\Access\Notifications\AccountChanged;
use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class AccountHelpTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        Notification::fake();
    }

    public function test_admin_corrects_a_mistyped_invitation_and_the_old_link_stops_working(): void
    {
        $invited = User::factory()->create(['email' => 'abebe@exmaple.com', 'password' => null]);
        $this->memberOf($this->school, SystemRoles::TEACHER, $invited);
        $membership = $this->membershipOf($invited, $this->school);
        $oldLink = SchoolInvitation::acceptUrl($invited);

        $this->actingInSchool($this->admin, $this->school)->get(route('school.staff.edit', $membership))
            ->assertOk()->assertSee('Invitation not accepted yet')->assertSee('Send the invitation again');

        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.members.account.email', $membership), ['email' => 'Abebe@Example.com'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $invited->refresh();
        $this->assertSame('abebe@example.com', $invited->email);
        Notification::assertSentTo($invited, SchoolInvitation::class);
        $this->assertTrue(AuditLog::query()->where('action', 'account.email_changed')->where('entity_id', $invited->id)->exists());

        $this->app['auth']->forgetGuards();
        $this->post('/logout');
        $this->get($oldLink)->assertForbidden();
        $this->get(SchoolInvitation::acceptUrl($invited))->assertOk();
    }

    public function test_activated_member_is_told_at_both_addresses(): void
    {
        $membership = $this->membershipOf($this->teacher, $this->school);
        $old = $this->teacher->email;

        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.members.account.email', $membership), ['email' => 'new.address@example.com'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($this->teacher->refresh(), AccountChanged::class, fn (AccountChanged $n) => $n->kind === AccountChanged::EMAIL_CHANGED_NEW);
        Notification::assertSentOnDemand(AccountChanged::class, fn (AccountChanged $n, array $channels, AnonymousNotifiable $to) => $n->kind === AccountChanged::EMAIL_CHANGED_OLD && $to->routes['mail'] === $old);

        // An address already in use is refused.
        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.members.account.email', $membership), ['email' => $this->otherTeacher->email])
            ->assertSessionHasErrors('account');
    }

    public function test_admin_turns_off_two_step_sign_in_for_someone_who_lost_their_phone(): void
    {
        $this->teacher->forceFill([
            'two_factor_secret' => encrypt('SECRET'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $membership = $this->membershipOf($this->teacher, $this->school);

        $this->actingInSchool($this->admin, $this->school)
            ->delete(route('school.members.account.two-factor', $membership))
            ->assertSessionHasNoErrors();

        $this->teacher->refresh();
        $this->assertNull($this->teacher->two_factor_secret);
        $this->assertNull($this->teacher->two_factor_confirmed_at);
        Notification::assertSentTo($this->teacher, AccountChanged::class, fn (AccountChanged $n) => $n->kind === AccountChanged::TWO_FACTOR_RESET);
        $this->assertTrue(AuditLog::query()->where('action', 'account.two_factor_reset')->exists());
    }

    public function test_student_accounts_are_helped_from_the_student_page(): void
    {
        $this->actingInSchool($this->admin, $this->school)->get(route('school.students.show', $this->student))
            ->assertOk()->assertSee('Sign-in and account')->assertSee(route('school.members.account.email', $this->membershipOf($this->studentUser, $this->school)));
    }

    public function test_accounts_shared_with_other_schools_and_other_limits_are_refused(): void
    {
        $membership = $this->membershipOf($this->teacher, $this->school);

        // A teacher cannot manage staff.
        $this->actingInSchool($this->otherTeacher, $this->school)
            ->put(route('school.members.account.email', $membership), ['email' => 'x@example.com'])
            ->assertForbidden();

        // Own account: use My account.
        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.members.account.email', $this->membershipOf($this->admin, $this->school)), ['email' => 'x@example.com'])
            ->assertSessionHasErrors('account');

        // The teacher also works at another school: only the platform team can change the sign-in.
        $other = School::factory()->create();
        $this->memberOf($other, SystemRoles::TEACHER, $this->teacher);
        $this->actingInSchool($this->admin, $this->school)->get(route('school.staff.edit', $membership))
            ->assertOk()->assertSee('also belongs to another school');
        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.members.account.email', $membership), ['email' => 'x@example.com'])
            ->assertSessionHasErrors('account');
        $this->assertNotSame('x@example.com', $this->teacher->refresh()->email);

        // Another school's admin gets nothing.
        $otherAdmin = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($otherAdmin, $other)
            ->put(route('school.members.account.email', $this->membershipOf($this->otherTeacher, $this->school)), ['email' => 'y@example.com'])
            ->assertNotFound();
    }
}
