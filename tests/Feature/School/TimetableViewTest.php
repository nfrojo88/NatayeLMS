<?php

namespace Tests\Feature\School;

use App\Domains\Access\SystemRoles;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class TimetableViewTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass(); // Thursday 2026-12-10

        app(CurrentSchool::class)->run($this->school, function () {
            app(AddTimetableEntry::class)->handle($this->offering, 1, '08:00', '08:40', 'B12');
            app(AddTimetableEntry::class)->handle($this->offering, 4, '09:00', '09:40', 'B12');
        });
    }

    public function test_student_sees_their_week_with_teacher_and_room(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->get(route('timetable.mine'))
            ->assertOk()
            ->assertSee('My timetable')
            ->assertSee($this->offering->subject->name)
            ->assertSee($this->teacher->name)
            ->assertSee('08:00–08:40')
            ->assertSee('Room B12')
            ->assertSee('Thursday')
            ->assertSee('Today')
            ->assertDontSee('Saturday');
    }

    public function test_teacher_sees_their_own_periods_and_holidays(): void
    {
        app(CurrentSchool::class)->run($this->school, fn () => SchoolEvent::create([
            'title' => 'Unity Day', 'category' => 'holiday', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-10',
        ]));

        $this->actingInSchool($this->teacher, $this->school)->get(route('timetable.mine'))
            ->assertOk()
            ->assertSee($this->section->label())
            ->assertSee('No classes: Unity Day');

        $this->actingInSchool($this->otherTeacher, $this->school)->get(route('timetable.mine'))
            ->assertOk()->assertSee('No timetable yet');
    }

    public function test_guardian_sees_a_verified_childs_timetable_only(): void
    {
        $parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);

        $this->actingInSchool($parent, $this->school)->get(route('family.timetable', $this->student))->assertNotFound();

        app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });

        $this->actingInSchool($parent, $this->school)->get(route('family.timetable', $this->student))
            ->assertOk()->assertSee($this->offering->subject->name);
        $this->actingInSchool($parent, $this->school)->get(route('family.timetable', $this->classmate))->assertNotFound();

        $token = $parent->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/children/{$this->student->id}/timetable")
            ->assertOk()
            ->assertJsonPath('data.0.day_of_week', 1)
            ->assertJsonPath('data.0.periods.0.room', 'B12')
            ->assertJsonPath('data.3.today', true);
    }

    public function test_student_api_timetable(): void
    {
        $token = $this->studentUser->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/student/timetable')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.3.periods.0.starts_at', '09:00')
            ->assertJsonPath('data.3.periods.0.teacher', $this->teacher->name);
    }

    public function test_guardian_sign_in_help_is_reachable_from_the_student_page(): void
    {
        $parent = User::factory()->create(['name' => 'Almaz Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $parent);
        app(CurrentSchool::class)->run($this->school, function () use ($parent) {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Almaz', 'relationship' => 'Mother', 'phone' => '+251911000002']);
            $link->guardian->update(['user_id' => $parent->id]);
        });
        $membership = $this->membershipOf($parent, $this->school);

        $this->actingInSchool($this->admin, $this->school)->get(route('school.students.show', $this->student))
            ->assertOk()->assertSee(route('school.members.account.show', $membership));

        $this->actingInSchool($this->admin, $this->school)->get(route('school.members.account.show', $membership))
            ->assertOk()->assertSee('Sign-in and account')->assertSee($parent->email);

        $this->actingInSchool($this->teacher, $this->school)->get(route('school.members.account.show', $membership))
            ->assertForbidden();
    }

    public function test_at_the_weekend_the_coming_week_is_shown(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 10:00:00')); // Saturday

        $this->actingInSchool($this->studentUser, $this->school)->get(route('timetable.mine'))
            ->assertOk()->assertSee('Next week')->assertSee('Dec 14');
    }
}
