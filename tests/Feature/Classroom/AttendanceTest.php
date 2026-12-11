<?php

namespace Tests\Feature\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AttendanceChangeLog;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private Section $section;

    private ClassOffering $offering;

    /** @var list<Student> */
    private array $students;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');

        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->offering = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->students = [
            $this->enrolledStudent($this->school, $this->section),
            $this->enrolledStudent($this->school, $this->section),
        ];
    }

    /**
     * @param  array<int, string>  $statuses  student index => status
     */
    private function mark(User $user, array $statuses, string $action = 'submit', string $date = '2026-12-10')
    {
        $marks = [];
        foreach ($statuses as $i => $status) {
            $marks[$this->students[$i]->id] = ['status' => $status, 'minutes_late' => $status === 'late' ? 10 : null];
        }

        return $this->actingInSchool($user, $this->school)->post("/classes/{$this->offering->id}/attendance", [
            'attendance_date' => $date, 'marks' => $marks, 'action' => $action,
        ]);
    }

    public function test_teacher_saves_a_draft_then_submits(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}/attendance")
            ->assertOk()->assertSee($this->students[0]->fullName());

        $this->mark($this->teacher, ['present', 'absent'], 'save')->assertSessionHasNoErrors();
        $this->mark($this->teacher, ['present', 'late'])->assertRedirect("/classes/{$this->offering->id}");

        $this->inSchool($this->school);
        $session = AttendanceSession::sole();
        $this->assertSame(AttendanceSessionStatus::Submitted, $session->status);
        $this->assertSame('2026-12-10', $session->attendance_date->toDateString());
        $this->assertSame(2, $session->records()->count());
        $late = $session->records()->where('student_id', $this->students[1]->id)->sole();
        $this->assertSame(AttendanceStatus::Late, $late->status);
        $this->assertSame(10, $late->minutes_late);
        // Editing a draft is not a correction.
        $this->assertSame(0, AttendanceChangeLog::count());
    }

    public function test_every_student_needs_a_status(): void
    {
        $this->mark($this->teacher, [0 => 'present'])->assertSessionHasErrors("marks.{$this->students[1]->id}.status");

        $this->inSchool($this->school);
        $this->assertSame(0, AttendanceSession::count());
    }

    public function test_future_dates_and_dates_outside_the_year_are_refused(): void
    {
        $this->mark($this->teacher, ['present', 'present'], 'submit', '2026-12-11')->assertSessionHasErrors('attendance_date');
        $this->mark($this->teacher, ['present', 'present'], 'submit', '2026-08-01')->assertSessionHasErrors('attendance_date');
    }

    public function test_submitted_attendance_cannot_be_changed_by_the_teacher(): void
    {
        $this->mark($this->teacher, ['present', 'present'])->assertSessionHasNoErrors();
        $this->mark($this->teacher, ['absent', 'absent'])->assertSessionHasErrors('marks');

        $this->inSchool($this->school);
        $this->assertSame(0, AttendanceRecord::where('status', 'absent')->count());

        // Correction route needs the approve permission.
        $record = AttendanceRecord::first();
        $this->actingInSchool($this->teacher, $this->school)
            ->put("/attendance/records/{$record->id}", ['status' => 'absent', 'reason' => 'x'])
            ->assertForbidden();
    }

    public function test_approver_corrects_with_a_reason_and_the_change_is_logged(): void
    {
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->mark($this->teacher, ['present', 'absent'])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $record = AttendanceRecord::where('student_id', $this->students[1]->id)->sole();

        $this->actingInSchool($director, $this->school)
            ->put("/attendance/records/{$record->id}", ['status' => 'excused'])
            ->assertSessionHasErrors('reason');

        $this->actingInSchool($director, $this->school)
            ->put("/attendance/records/{$record->id}", ['status' => 'excused', 'reason' => 'Medical note received'])
            ->assertSessionHasNoErrors();

        $this->assertSame(AttendanceStatus::Excused, $record->refresh()->status);
        $log = AttendanceChangeLog::sole();
        $this->assertSame(AttendanceStatus::Absent, $log->old_status);
        $this->assertSame(AttendanceStatus::Excused, $log->new_status);
        $this->assertSame('Medical note received', $log->reason);
        $this->assertSame($director->id, $log->changed_by_user_id);

        $session = AttendanceSession::sole();
        $this->actingInSchool($director, $this->school)->post("/attendance/{$session->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame(AttendanceSessionStatus::Approved, $session->refresh()->status);

        $this->actingInSchool($director, $this->school)->get("/attendance/{$session->id}")
            ->assertOk()->assertSee('Medical note received');
    }

    public function test_drafts_cannot_be_approved_or_corrected(): void
    {
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->mark($this->teacher, ['present', 'present'], 'save');

        $this->inSchool($this->school);
        $session = AttendanceSession::sole();

        $this->actingInSchool($director, $this->school)->post("/attendance/{$session->id}/approve")->assertSessionHasErrors('status');
        $this->actingInSchool($director, $this->school)
            ->put('/attendance/records/'.AttendanceRecord::first()->id, ['status' => 'absent', 'reason' => 'x'])
            ->assertSessionHasErrors('status');
    }

    public function test_teachers_only_take_attendance_for_their_own_classes(): void
    {
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);

        $this->actingInSchool($other, $this->school)->get("/classes/{$this->offering->id}/attendance")->assertForbidden();
        $this->mark($other, ['present', 'present'])->assertForbidden();
        $this->actingInSchool($other, $this->school)->get("/classes/{$this->offering->id}")->assertForbidden();
        $this->actingInSchool($other, $this->school)->get('/attendance')->assertForbidden();

        // "My classes" lists only assigned classes.
        $this->actingInSchool($this->teacher, $this->school)->get('/classes')->assertOk()->assertSee('Mathematics');
        $this->actingInSchool($other, $this->school)->get('/classes')->assertOk()->assertDontSee('Mathematics');
    }

    public function test_only_enrolled_students_are_on_the_register(): void
    {
        $this->inSchool($this->school);
        $outsider = Student::factory()->active()->create();

        $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->offering->id}/attendance", [
            'attendance_date' => '2026-12-10',
            'action' => 'submit',
            'marks' => [
                $this->students[0]->id => ['status' => 'present'],
                $this->students[1]->id => ['status' => 'present'],
                $outsider->id => ['status' => 'absent'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, AttendanceRecord::count());
        $this->assertFalse(AttendanceRecord::where('student_id', $outsider->id)->exists());
    }

    public function test_attendance_list_and_dashboard_for_school_staff(): void
    {
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->mark($this->teacher, ['present', 'absent']);

        $this->actingInSchool($director, $this->school)->get('/attendance?status=submitted')
            ->assertOk()->assertSee('Mathematics');
        $this->actingInSchool($director, $this->school)->get('/dashboard')
            ->assertOk()->assertSee('1 register awaiting approval');
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertOk();
    }
}
