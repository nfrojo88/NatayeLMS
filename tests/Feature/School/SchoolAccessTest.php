<?php

namespace Tests\Feature\School;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Http\Middleware\ResolveCurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\TestCase;

class SchoolAccessTest extends TestCase
{
    public function test_single_school_member_goes_straight_to_their_school(): void
    {
        $school = School::factory()->create();
        $user = $this->memberOf($school, SystemRoles::TEACHER);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee($school->name)
            ->assertSessionHas(ResolveCurrentSchool::SESSION_KEY, $school->id);
    }

    public function test_member_of_several_schools_must_choose_one(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $user = $this->memberOf($schoolA, SystemRoles::TEACHER);
        $this->memberOf($schoolB, SystemRoles::TEACHER, $user);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('schools.select'));
        $this->actingAs($user)->get('/schools/select')->assertOk()->assertSee($schoolA->name)->assertSee($schoolB->name);

        $this->actingAs($user)->post('/schools/select', ['school_id' => $schoolB->id])->assertRedirect('/dashboard');
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($schoolB->name);
    }

    public function test_cannot_choose_a_school_without_membership(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $user = $this->memberOf($schoolA, SystemRoles::TEACHER);

        $this->actingAs($user)->post('/schools/select', ['school_id' => $schoolB->id])->assertForbidden();
    }

    public function test_a_forged_session_school_is_ignored(): void
    {
        [$schoolA, $schoolB] = School::factory()->count(2)->create();
        $user = $this->memberOf($schoolA, SystemRoles::TEACHER);

        $this->actingInSchool($user, $schoolB)->get('/dashboard')
            ->assertOk()
            ->assertSee($schoolA->name)
            ->assertDontSee($schoolB->name);
    }

    public function test_suspended_school_blocks_its_members(): void
    {
        $school = School::factory()->suspended()->create();
        $user = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingAs($user)->get('/dashboard')->assertForbidden()->assertSee('No school access');
    }

    public function test_pending_school_allows_setup_with_notice(): void
    {
        $school = School::factory()->pending()->create();
        $user = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('not yet activated');
    }

    public function test_suspended_membership_blocks_access(): void
    {
        $school = School::factory()->create();
        $user = $this->memberOf($school, SystemRoles::TEACHER);
        $this->membershipOf($user, $school)->update(['membership_status' => MembershipStatus::Suspended]);

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_user_without_any_school_sees_no_access_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertForbidden()->assertSee('No school access');
    }
}
