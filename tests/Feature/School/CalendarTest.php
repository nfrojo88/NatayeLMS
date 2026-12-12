<?php

namespace Tests\Feature\School;

use App\Domains\Calendar\Models\SchoolEvent;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass(); // today is Thursday 2026-12-10
    }

    private function addEvent(array $values): void
    {
        $this->actingInSchool($this->admin, $this->school)
            ->post(route('school.calendar.store'), $values + ['audience' => 'everyone', 'description' => ''])
            ->assertRedirect(route('school.calendar.index', ['month' => substr($values['starts_on'], 0, 7)]));
    }

    public function test_admin_adds_events_and_each_member_sees_what_is_meant_for_them(): void
    {
        $this->addEvent(['title' => 'Genna', 'category' => 'holiday', 'starts_on' => '2026-12-21', 'ends_on' => '2026-12-22', 'audience' => 'staff']);
        $this->addEvent(['title' => 'Staff planning day', 'category' => 'meeting', 'starts_on' => '2026-12-15', 'audience' => 'staff']);

        // A holiday concerns everyone, whatever was chosen.
        $this->assertSame('everyone', SchoolEvent::withoutGlobalScopes()->where('title', 'Genna')->firstOrFail()->audience->value);

        $this->actingInSchool($this->teacher, $this->school)->get(route('school.calendar.index'))
            ->assertOk()->assertSee('Genna')->assertSee('Staff planning day');

        $this->actingInSchool($this->studentUser, $this->school)->get(route('school.calendar.index'))
            ->assertOk()->assertSee('Genna')->assertDontSee('Staff planning day');

        $this->actingInSchool($this->studentUser, $this->school)->get(route('dashboard'))
            ->assertOk()->assertSee('Coming up')->assertSee('Genna');

        $this->actingInSchool($this->studentUser, $this->school)->getJson(route('school.calendar.index', ['month' => '2027-01']))
            ->assertOk()->assertDontSee('Genna');
    }

    public function test_only_calendar_managers_change_it_and_dates_are_checked(): void
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post(route('school.calendar.store'), ['title' => 'Party', 'category' => 'event', 'audience' => 'everyone', 'starts_on' => '2026-12-18'])
            ->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)
            ->post(route('school.calendar.store'), ['title' => 'Backwards', 'category' => 'event', 'audience' => 'everyone', 'starts_on' => '2026-12-18', 'ends_on' => '2026-12-17'])
            ->assertSessionHasErrors('ends_on');

        $this->actingInSchool($this->admin, $this->school)
            ->post(route('school.calendar.store'), ['title' => 'Too long', 'category' => 'event', 'audience' => 'everyone', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31'])
            ->assertSessionHasErrors('ends_on');

        $this->addEvent(['title' => 'Sports day', 'category' => 'event', 'starts_on' => '2026-12-18']);
        $event = SchoolEvent::withoutGlobalScopes()->where('title', 'Sports day')->firstOrFail();

        $this->actingInSchool($this->admin, $this->school)
            ->put(route('school.calendar.update', $event), ['title' => 'Sports day (moved)', 'category' => 'event', 'audience' => 'everyone', 'starts_on' => '2026-12-19'])
            ->assertRedirect();
        $this->assertSame('2026-12-19', $event->refresh()->ends_on->toDateString());

        $this->actingInSchool($this->admin, $this->school)->delete(route('school.calendar.destroy', $event))->assertRedirect();
        $this->assertNull(SchoolEvent::withoutGlobalScopes()->find($event->id));
    }

    public function test_no_attendance_is_taken_on_a_holiday(): void
    {
        $this->addEvent(['title' => 'Unity Day', 'category' => 'closure', 'starts_on' => '2026-12-10']);

        $this->actingInSchool($this->teacher, $this->school)
            ->get(route('school.classes.attendance', $this->offering))
            ->assertOk()->assertSee('No classes on this day')->assertSee('Unity Day');

        $this->actingInSchool($this->teacher, $this->school)
            ->post(route('school.classes.attendance.store', $this->offering), [
                'attendance_date' => '2026-12-10',
                'marks' => [$this->student->id => ['status' => 'present'], $this->classmate->id => ['status' => 'present']],
                'action' => 'submit',
            ])
            ->assertSessionHasErrors('attendance_date');

        $this->assertDatabaseCount('attendance_sessions', 0);

        // The day before is an ordinary school day.
        $this->actingInSchool($this->teacher, $this->school)
            ->post(route('school.classes.attendance.store', $this->offering), [
                'attendance_date' => '2026-12-09',
                'marks' => [$this->student->id => ['status' => 'present'], $this->classmate->id => ['status' => 'present']],
                'action' => 'submit',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_mobile_app_reads_a_month(): void
    {
        $this->addEvent(['title' => 'Exam week', 'category' => 'exams', 'starts_on' => '2026-12-28', 'ends_on' => '2027-01-02']);
        $this->addEvent(['title' => 'Staff only', 'category' => 'meeting', 'starts_on' => '2026-12-14', 'audience' => 'staff']);
        $token = $this->studentUser->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards(); // only the token from here on

        $this->withToken($token)->getJson('/api/v1/calendar?month=2027-01')
            ->assertOk()
            ->assertJsonPath('meta.month', '2027-01')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Exam week')
            ->assertJsonPath('data.0.ends_on', '2027-01-02');

        $this->withToken($token)->getJson('/api/v1/calendar')
            ->assertOk()->assertJsonMissing(['title' => 'Staff only']);

        $this->withToken($token)->getJson('/api/v1/calendar?month=nope')->assertUnprocessable();
    }
}
