<?php

namespace Tests\Feature\School;

use App\Domains\Communication\Models\Announcement;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

/**
 * Times are stored in UTC and shown in the school's time zone.
 */
class SchoolTimeZoneTest extends TestCase
{
    use BuildsAssessmentClass;

    public function test_times_are_shown_in_the_schools_time_zone(): void
    {
        $this->buildClass();
        $this->school->update(['timezone' => 'Africa/Addis_Ababa']); // UTC+3

        $announcement = app(CurrentSchool::class)->run($this->school, fn () => Announcement::create([
            'title' => 'Sports day', 'body' => 'Bring water.', 'audience_type' => 'all', 'status' => 'published',
            'published_at' => Carbon::parse('2026-12-10 06:00:00', 'UTC'), 'created_by_user_id' => $this->admin->id,
        ]));

        $this->actingInSchool($this->admin, $this->school)->get("/announcements/{$announcement->id}")
            ->assertOk()->assertSee('December 10, 2026 09:00')->assertDontSee('06:00');

        $this->actingInSchool($this->admin, $this->school)->get('/announcements/manage')->assertOk()->assertSee('Dec 10, 2026');
    }
}
