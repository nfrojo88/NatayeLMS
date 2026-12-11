<?php

namespace Tests\Feature\Auth;

use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    private function invitedMember(): array
    {
        $school = School::factory()->create();
        $user = User::factory()->invited()->create();
        $membership = SchoolMembership::factory()->invited()->create(['school_id' => $school->id, 'user_id' => $user->id]);

        return [$school, $user, $membership];
    }

    public function test_invitation_link_shows_the_password_form(): void
    {
        [, $user] = $this->invitedMember();

        $this->get(SchoolInvitation::acceptUrl($user))->assertOk()->assertSee($user->email);
    }

    public function test_unsigned_or_tampered_links_are_rejected(): void
    {
        [, $user] = $this->invitedMember();

        $this->get(route('invitations.show', $user))->assertForbidden();
        $this->get(SchoolInvitation::acceptUrl($user).'x')->assertForbidden();
    }

    public function test_expired_links_are_rejected(): void
    {
        [, $user] = $this->invitedMember();
        $url = URL::temporarySignedRoute('invitations.show', now()->subMinute(), ['user' => $user->id]);

        $this->get($url)->assertForbidden();
    }

    public function test_accepting_sets_the_password_activates_memberships_and_signs_in(): void
    {
        [$school, $user, $membership] = $this->invitedMember();
        $url = SchoolInvitation::acceptUrl($user);

        $this->post($url, ['password' => 'a-Strong-pass-123', 'password_confirmation' => 'a-Strong-pass-123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertTrue($user->hasAcceptedInvitation());
        $this->assertNotNull($user->email_verified_at);

        $membership = SchoolMembership::acrossSchools()->find($membership->id);
        $this->assertSame(MembershipStatus::Active, $membership->membership_status);
        $this->assertNotNull($membership->joined_at);
    }

    public function test_a_link_cannot_be_used_again_after_acceptance(): void
    {
        [, $user] = $this->invitedMember();
        $url = SchoolInvitation::acceptUrl($user);
        $this->post($url, ['password' => 'a-Strong-pass-123', 'password_confirmation' => 'a-Strong-pass-123']);
        $this->post('/logout');
        $passwordHash = $user->fresh()->password;

        $this->post($url, ['password' => 'another-Pass-456', 'password_confirmation' => 'another-Pass-456'])
            ->assertRedirect('/login');

        $this->assertSame($passwordHash, $user->fresh()->password);
    }

    public function test_password_must_be_confirmed(): void
    {
        [, $user] = $this->invitedMember();

        $this->post(SchoolInvitation::acceptUrl($user), ['password' => 'a-Strong-pass-123', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
    }
}
