<?php

namespace Tests\Feature\School;

use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\Models\School;
use Tests\TestCase;

class SchoolSettingsTest extends TestCase
{
    public function test_school_admin_updates_profile_and_settings(): void
    {
        $school = School::factory()->create(['timezone' => 'UTC']);
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($admin, $school)->put('/school/settings', [
            'name' => 'Renamed School',
            'email' => 'office@example.com',
            'phone' => '+251 11 000 0000',
            'city' => 'Adama',
            'timezone' => 'Africa/Addis_Ababa',
            'settings' => ['campuses_enabled' => '1', 'allow_late_submissions' => '0'],
        ])->assertRedirect(route('school.settings.edit'));

        $school->refresh();
        $this->assertSame('Renamed School', $school->name);
        $this->assertSame('Africa/Addis_Ababa', $school->timezone);
        $this->assertTrue($school->setting('campuses_enabled'));
        $this->assertFalse($school->setting('allow_late_submissions'));

        $log = AuditLog::where('action', 'schools.updated')->where('entity_id', $school->id)->latest('id')->firstOrFail();
        $this->assertSame('Renamed School', $log->new_values_json['name']);
        $this->assertSame($admin->id, $log->actor_user_id);
    }

    public function test_invalid_timezone_is_rejected(): void
    {
        $school = School::factory()->create();
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($admin, $school)->put('/school/settings', ['name' => 'X', 'timezone' => 'Mars/Base'])
            ->assertSessionHasErrors('timezone');
    }

    public function test_teacher_cannot_change_settings(): void
    {
        $school = School::factory()->create();
        $teacher = $this->memberOf($school, SystemRoles::TEACHER);

        $this->actingInSchool($teacher, $school)->get('/school/settings')->assertForbidden();
        $this->actingInSchool($teacher, $school)->put('/school/settings', ['name' => 'Hacked', 'timezone' => 'UTC'])->assertForbidden();
        $this->assertNotSame('Hacked', $school->fresh()->name);
    }

    public function test_school_admin_dashboard_shows_setup_checklist_with_real_counts(): void
    {
        $school = School::factory()->create(['phone' => null]);
        $admin = $this->memberOf($school, SystemRoles::SCHOOL_ADMIN);

        $this->actingInSchool($admin, $school)->get('/dashboard')
            ->assertOk()
            ->assertSee('School setup')
            ->assertSee('1 active · 0 invited')
            ->assertSee('Open settings');
    }
}
