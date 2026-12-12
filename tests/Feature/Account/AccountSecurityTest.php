<?php

namespace Tests\Feature\Account;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    /**
     * Turn two-step sign-in on for a user, the way the account page does.
     */
    private function enableTwoFactor(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')->assertRedirect();

        $user->refresh();
        $this->actingAs($user)->get('/account')->assertOk()->assertSee(decrypt($user->two_factor_secret));

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->actingAs($user)->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();

        $this->assertNotNull($user->refresh()->two_factor_confirmed_at);
    }

    public function test_member_updates_profile_and_password(): void
    {
        $email = $this->teacher->email;

        $this->actingAs($this->teacher)->get('/account')->assertOk()->assertSee($email);
        $this->actingAs($this->teacher)->put('/user/profile-information', ['name' => 'Selam T.', 'phone' => '+251911222333', 'email' => 'other@example.com'])
            ->assertRedirect();
        $this->teacher->refresh();
        $this->assertSame(['Selam T.', '+251911222333', $email], [$this->teacher->name, $this->teacher->phone, $this->teacher->email]);

        $this->actingAs($this->teacher)->put('/user/password', ['current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->actingAs($this->teacher)->put('/user/password', ['current_password' => 'password', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertSessionHas('status', 'password-updated');
        $this->actingAs($this->teacher)->get('/account')->assertSee('Password changed.');
    }

    public function test_two_step_sign_in(): void
    {
        $this->enableTwoFactor($this->teacher);
        $recovery = $this->teacher->recoveryCodes()[0];

        auth()->logout();
        $this->post('/login', ['email' => $this->teacher->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk()->assertSee('authenticator app');

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect();
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['recovery_code' => $recovery])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->teacher);
        $this->assertNotContains($recovery, $this->teacher->refresh()->recoveryCodes());
    }

    public function test_school_can_require_two_step_sign_in_for_staff(): void
    {
        $settings = fn (bool $on) => ['name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['require_two_factor_staff' => $on ? '1' : '0']];

        // The admin cannot lock themselves out.
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', $settings(true))
            ->assertSessionHasErrors('settings.require_two_factor_staff');

        $this->enableTwoFactor($this->admin);
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', $settings(true))->assertSessionHasNoErrors();
        $this->assertTrue($this->school->refresh()->setting('require_two_factor_staff'));

        // Staff without it are sent to set it up; students are not affected.
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertRedirect('/account');
        $this->actingInSchool($this->teacher, $this->school)->get('/account')->assertOk();
        $this->actingInSchool($this->studentUser, $this->school)->get('/dashboard')->assertOk();
        $this->actingInSchool($this->admin, $this->school)->get('/dashboard')->assertOk();

        $this->enableTwoFactor($this->teacher);
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertOk();
    }

    public function test_member_signs_out_their_mobile_app_only(): void
    {
        $mine = $this->studentUser->createToken('Phone')->accessToken;
        $theirs = $this->teacher->createToken('Phone')->accessToken;

        $this->actingAs($this->studentUser)->get('/account')->assertSee('Phone');
        $this->actingAs($this->studentUser)->delete("/account/tokens/{$theirs->id}")->assertNotFound();
        $this->actingAs($this->studentUser)->delete("/account/tokens/{$mine->id}")->assertRedirect();

        $this->assertModelMissing($mine);
        $this->assertModelExists($theirs);
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', SecurityHeaders::CONTENT_SECURITY_POLICY);
    }

    public function test_two_step_changes_ask_for_the_password_and_return_to_the_account_page(): void
    {
        $this->actingAs($this->teacher)->get('/account')->assertOk()
            ->assertSee(route('account.confirm'))
            ->assertDontSee(route('two-factor.enable'));

        $this->actingAs($this->teacher)->get(route('account.confirm'))->assertRedirect(route('password.confirm'));

        $this->actingAs($this->teacher)->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertRedirect(route('account.confirm'));

        $this->actingAs($this->teacher)->get('/account')->assertOk()->assertSee(route('two-factor.enable'));
    }
}
