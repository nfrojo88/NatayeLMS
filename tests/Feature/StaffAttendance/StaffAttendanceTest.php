<?php

namespace Tests\Feature\StaffAttendance;

use App\Domains\Access\SystemRoles;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\StaffAttendance\Models\StaffAttendanceRecord;
use App\Domains\StaffAttendance\StaffAttendanceStatus;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class StaffAttendanceTest extends TestCase
{
    private School $school;

    private User $registrar;

    private User $teacher;

    private User $teacher2;

    protected function setUp(): void
    {
        parent::setUp();
        // Monday, 08:20 in Addis Ababa.
        Date::setTestNow('2027-01-11 05:20:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher2 = $this->memberOf($this->school, SystemRoles::TEACHER);
    }

    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    private function membership(User $user): SchoolMembership
    {
        return SchoolMembership::withoutGlobalScopes()->where('user_id', $user->id)->where('school_id', $this->school->id)->firstOrFail();
    }

    private function office()
    {
        return $this->actingInSchool($this->registrar, $this->school);
    }

    private function record(User $user, string $date = '2027-01-11'): ?StaffAttendanceRecord
    {
        return StaffAttendanceRecord::withoutGlobalScopes()->where('membership_id', $this->membership($user)->id)->whereDate('date', $date)->first();
    }

    public function test_the_office_keeps_the_register_and_leave_fills_itself_in(): void
    {
        $onLeave = $this->membership($this->teacher2);
        app(CurrentSchool::class)->run($this->school, fn () => LeaveRequest::create([
            'membership_id' => $onLeave->id, 'starts_on' => '2027-01-11', 'ends_on' => '2027-01-12', 'reason' => 'training', 'status' => 'approved',
        ]));

        $this->office()->get('/staff-attendance')->assertOk()->assertSeeText($this->teacher->name)->assertSeeText('On leave');

        $t = $this->membership($this->teacher)->id;
        $this->office()->put('/staff-attendance', ['date' => '2027-01-11', 'rows' => [
            $t => ['status' => 'late', 'arrived_at' => '08:40', 'note' => 'Taxi strike'],
            $onLeave->id => ['status' => 'absent'],
        ]])->assertSessionHas('status', 'Saved for 2 people.');

        $this->assertSame(StaffAttendanceStatus::Late, $this->record($this->teacher)->status);
        $this->assertSame('08:40', $this->record($this->teacher)->arrived_at);
        $this->assertSame(StaffAttendanceStatus::Leave, $this->record($this->teacher2)->status);
        $this->assertSame('Training', $this->record($this->teacher2)->note);

        // Everyone else becomes present.
        $this->office()->post('/staff-attendance/present-rest', ['date' => '2027-01-11'])->assertSessionHas('status', '1 more person marked present.');
        $this->assertSame(StaffAttendanceStatus::Present, $this->record($this->registrar)->status);

        // Not for days to come or holidays.
        $this->office()->put('/staff-attendance', ['date' => '2027-01-12', 'rows' => [$t => ['status' => 'present']]])->assertSessionHasErrors('date');
        app(CurrentSchool::class)->run($this->school, fn () => SchoolEvent::create(['title' => 'Timket', 'category' => 'holiday', 'starts_on' => '2027-01-08', 'ends_on' => '2027-01-08']));
        $this->office()->put('/staff-attendance', ['date' => '2027-01-08', 'rows' => [$t => ['status' => 'present']]])->assertSessionHasErrors('date');

        // The month summary counts it all; the holiday is not a school day.
        $page = $this->office()->get('/staff-attendance/month?month=2027-01')->assertOk()->assertSeeText('6 school days so far.');
        $page->assertSeeText($this->teacher->name);

        $this->office()->get('/staff-attendance/month?month=2027-01&print=1')->assertOk();
    }

    public function test_staff_check_themselves_in_when_the_school_allows_it(): void
    {
        $teacher = fn () => $this->actingInSchool($this->teacher, $this->school);
        $teacher()->post('/staff-attendance/check-in')->assertSessionHasErrors('check_in');

        $this->office()->put('/staff-attendance/settings', ['staff_check_in' => 1, 'staff_start_time' => '08:00'])->assertSessionHasNoErrors();
        $teacher()->get('/dashboard')->assertOk()->assertSeeText('You have not checked in today.');

        $teacher()->post('/staff-attendance/check-in')->assertSessionHas('status', 'Checked in at 08:20 (late).');
        $this->assertTrue($this->record($this->teacher)->self_checked_in);
        $teacher()->post('/staff-attendance/check-in');
        $this->assertSame(1, StaffAttendanceRecord::withoutGlobalScopes()->count());

        Date::setTestNow('2027-01-11 13:05:00');
        $teacher()->post('/staff-attendance/check-out')->assertSessionHas('status', 'Checked out at 16:05.');
        $teacher()->get('/staff-attendance/mine')->assertOk()->assertSeeText('16:05')->assertSeeText('Late');

        // Someone who has not checked in cannot check out.
        $this->actingInSchool($this->teacher2, $this->school)->post('/staff-attendance/check-out')->assertSessionHasErrors('check_in');
    }

    public function test_only_the_office_sees_the_register(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/staff-attendance')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get('/staff-attendance/mine')->assertOk();

        $parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($parent, $this->school)->get('/staff-attendance/mine')->assertForbidden();
        $this->actingInSchool($parent, $this->school)->post('/staff-attendance/check-in')->assertForbidden();
    }
}
