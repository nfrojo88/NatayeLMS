<?php

namespace Tests\Feature\Platform;

use App\Domains\Access\Notifications\SchoolInvitation;
use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SchoolOnboardingTest extends TestCase
{
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Bole Primary School',
            'code' => 'bole01',
            'timezone' => 'Africa/Addis_Ababa',
            'city' => 'Addis Ababa',
            'admin_name' => 'Hanna Bekele',
            'admin_email' => 'Hanna@Example.com',
        ], $overrides);
    }

    public function test_platform_admin_creates_a_pending_school_and_invites_its_admin(): void
    {
        Notification::fake();
        $admin = User::factory()->platformAdmin()->create();

        $response = $this->actingAs($admin)->post('/platform/schools', $this->validPayload());

        $school = School::where('code', 'BOLE01')->firstOrFail();
        $response->assertRedirect(route('platform.schools.show', $school));
        $this->assertSame(SchoolStatus::Pending, $school->status);
        $this->assertSame('bole-primary-school', $school->slug);

        $schoolAdmin = User::where('email', 'hanna@example.com')->firstOrFail();
        $membership = $this->membershipOf($schoolAdmin, $school);
        $this->assertSame(MembershipStatus::Invited, $membership->membership_status);
        $this->assertTrue($membership->roles->contains('code', SystemRoles::SCHOOL_ADMIN));

        Notification::assertSentTo($schoolAdmin, SchoolInvitation::class);
        $this->assertTrue(AuditLog::where('action', 'schools.created')->where('entity_id', $school->id)->exists());
    }

    public function test_school_code_must_be_unique(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        School::factory()->create(['code' => 'BOLE01']);

        $this->actingAs($admin)->post('/platform/schools', $this->validPayload())->assertSessionHasErrors('code');
    }

    public function test_non_platform_users_cannot_manage_schools(): void
    {
        $school = School::factory()->create();
        $schoolAdmin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($schoolAdmin, $school)->get('/platform/schools')->assertForbidden();
        $this->actingInSchool($schoolAdmin, $school)->post('/platform/schools', $this->validPayload())->assertForbidden();
    }

    public function test_platform_admin_activates_and_suspends_a_school(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $school = School::factory()->pending()->create();

        $this->actingAs($admin)->patch("/platform/schools/{$school->id}/status", ['status' => 'active'])->assertRedirect();
        $this->assertSame(SchoolStatus::Active, $school->fresh()->status);

        $this->actingAs($admin)->patch("/platform/schools/{$school->id}/status", ['status' => 'suspended']);
        $this->assertSame(SchoolStatus::Suspended, $school->fresh()->status);
    }

    public function test_invalid_status_transitions_are_refused(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $school = School::factory()->pending()->create();

        $this->actingAs($admin)->patch("/platform/schools/{$school->id}/status", ['status' => 'suspended'])
            ->assertSessionHasErrors('status');
        $this->assertSame(SchoolStatus::Pending, $school->fresh()->status);
    }

    public function test_platform_admin_without_membership_lands_on_platform_area(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('platform.schools.index'));
        $this->actingAs($admin)->get('/platform/schools')->assertOk();
    }

    public function test_school_list_shows_an_honest_empty_state(): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)->get('/platform/schools')->assertOk()->assertSee('No schools yet');
    }
}
