<?php

namespace Tests\Feature\Auth;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_login_page_is_shown(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_member_can_sign_in_and_reach_the_dashboard(): void
    {
        $school = School::factory()->create();
        $user = $this->memberOf($school, SystemRoles::TEACHER);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->get('/dashboard')->assertOk()->assertSee($school->name);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invited_user_without_password_cannot_sign_in(): void
    {
        $user = User::factory()->invited()->create();

        $this->post('/login', ['email' => $user->email, 'password' => ''])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_sign_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Your account has been suspended.']);
        $this->assertGuest();
    }

    public function test_a_user_suspended_mid_session_is_signed_out(): void
    {
        $school = School::factory()->create();
        $user = $this->memberOf($school, SystemRoles::TEACHER);
        $this->actingAs($user);

        $user->forceFill(['status' => 'suspended'])->save();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_self_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
