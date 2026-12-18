<?php

namespace Tests\Feature\Timetable;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Enums\LeaveStatus;
use App\Domains\Timetable\Models\LeaveRequest;
use App\Domains\Timetable\Models\StaffAbsence;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $director;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00'); // a Thursday
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher->update(['name' => 'Almaz Teacher']);

        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $offering = $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        // Maths on Mondays and Tuesdays.
        app(CurrentSchool::class)->run($this->school, function () use ($year, $offering) {
            foreach ([1, 2] as $day) {
                TimetableEntry::create([
                    'academic_year_id' => $year->id, 'section_id' => $offering->section_id, 'class_offering_id' => $offering->id,
                    'day_of_week' => $day, 'starts_at' => '08:00', 'ends_at' => '08:45', 'subject_id' => $offering->subject_id,
                    'teacher_membership_id' => $offering->teacher_membership_id,
                ]);
            }
        });
    }

    private function ask(User $user, array $data = [])
    {
        return $this->actingInSchool($user, $this->school)->post('/leave', $data + [
            'starts_on' => '2026-12-14', 'ends_on' => '2026-12-15', 'reason' => 'training', 'note' => 'Maths teachers workshop.',
        ]);
    }

    public function test_teacher_asks_and_director_approves_into_cover(): void
    {
        Notification::fake();
        $this->actingInSchool($this->teacher, $this->school)->get('/leave')->assertOk()->assertSee('No leave requests yet')->assertDontSee('Requests to answer');
        $this->ask($this->teacher)->assertSessionHas('status', 'Leave requested. You will be told when it is answered.');
        $this->ask($this->teacher, ['starts_on' => '2026-12-15', 'ends_on' => '2026-12-16'])->assertSessionHasErrors('starts_on');
        $this->ask($this->teacher, ['starts_on' => '2026-11-20', 'ends_on' => '2026-11-20'])->assertSessionHasErrors('starts_on');
        $this->ask($this->teacher, ['starts_on' => '2027-01-04', 'ends_on' => '2027-02-10'])->assertSessionHasErrors('ends_on');
        $this->actingInSchool($this->teacher, $this->school)->get('/leave')->assertSee('Waiting for an answer')->assertSee('Maths teachers workshop.');

        // The director sees the lessons that need cover, then approves.
        $leave = LeaveRequest::withoutGlobalScopes()->sole();
        $this->actingInSchool($this->director, $this->school)->get('/leave')->assertSee('Requests to answer');
        $this->actingInSchool($this->director, $this->school)->get('/leave/requests')->assertOk()->assertSee('Almaz Teacher')->assertSee('2 lessons to cover');
        $this->actingInSchool($this->teacher, $this->school)->post("/leave/{$leave->id}/approve")->assertForbidden();

        $this->actingInSchool($this->director, $this->school)->post("/leave/{$leave->id}/approve", ['decision_note' => 'Enjoy the workshop.'])
            ->assertSessionHas('status', 'Leave approved for Almaz Teacher. Choose who covers each lesson.');
        $absence = StaffAbsence::withoutGlobalScopes()->sole();
        $this->assertSame(['2026-12-14', '2026-12-15', 'training'], [$absence->starts_on->toDateString(), $absence->ends_on->toDateString(), $absence->reason->value]);
        $leave->refresh();
        $this->assertSame(LeaveStatus::Approved, $leave->status);
        $this->assertSame($absence->id, $leave->staff_absence_id);
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_LEAVE
            && $n->body === 'Your leave from Dec 14 to Dec 15 was approved.');

        // An answered request cannot be answered again or withdrawn.
        $this->actingInSchool($this->director, $this->school)->post("/leave/{$leave->id}/decline", ['decision_note' => 'x'])->assertSessionHasErrors('leave');
        $this->actingInSchool($this->teacher, $this->school)->post("/leave/{$leave->id}/withdraw");
        $this->assertSame(LeaveStatus::Approved, $leave->fresh()->status);
        $this->actingInSchool($this->director, $this->school)->get("/cover/{$absence->id}")->assertOk();
    }

    public function test_decline_withdraw_and_staff_only(): void
    {
        Notification::fake();
        $this->ask($this->teacher);
        $leave = LeaveRequest::withoutGlobalScopes()->sole();
        $this->actingInSchool($this->director, $this->school)->post("/leave/{$leave->id}/decline")->assertSessionHasErrors('decision_note');
        $this->actingInSchool($this->director, $this->school)->post("/leave/{$leave->id}/decline", ['decision_note' => 'Exams that week.'])
            ->assertSessionHas('status', 'Leave declined.');
        $this->assertSame(0, StaffAbsence::withoutGlobalScopes()->count());
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn ($n) => str_ends_with($n->body, 'was declined: Exams that week.'));

        // A declined request frees the days; a pending one can be withdrawn.
        $this->ask($this->teacher)->assertSessionHasNoErrors();
        $second = LeaveRequest::withoutGlobalScopes()->latest('id')->first();
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($other, $this->school)->post("/leave/{$second->id}/withdraw")->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->post("/leave/{$second->id}/withdraw")->assertSessionHas('status', 'Request withdrawn.');
        $this->assertSame(LeaveStatus::Withdrawn, $second->fresh()->status);

        // The director cannot answer their own request; the admin can. Non-teachers get no cover absence.
        $this->ask($this->director, ['reason' => 'personal']);
        $own = LeaveRequest::withoutGlobalScopes()->latest('id')->first();
        $this->actingInSchool($this->director, $this->school)->post("/leave/{$own->id}/approve")->assertForbidden();
        $this->actingInSchool($this->director, $this->school)->get('/leave/requests')->assertDontSee('Personal leave');
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($admin, $this->school)->post("/leave/{$own->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame(0, StaffAbsence::withoutGlobalScopes()->count());

        // Students and parents have no leave page.
        $student = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->actingInSchool($student, $this->school)->get('/leave')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get('/leave/requests')->assertForbidden();
    }

    public function test_approval_refused_when_office_already_recorded_an_absence(): void
    {
        $this->ask($this->teacher);
        $this->actingInSchool($this->director, $this->school)->post('/cover', [
            'membership_id' => $this->membershipOf($this->teacher, $this->school)->id, 'starts_on' => '2026-12-15', 'ends_on' => '2026-12-15', 'reason' => 'illness',
        ]);
        $leave = LeaveRequest::withoutGlobalScopes()->sole();
        $this->actingInSchool($this->director, $this->school)->post("/leave/{$leave->id}/approve")->assertSessionHasErrors('leave');
        $this->assertSame(LeaveStatus::Pending, $leave->fresh()->status);
    }
}
