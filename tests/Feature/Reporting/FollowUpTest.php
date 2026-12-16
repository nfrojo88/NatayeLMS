<?php

namespace Tests\Feature\Reporting;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Collection;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class FollowUpTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    private User $teacher;

    private Section $section;

    private ClassOffering $maths;

    private ClassOffering $english;

    private Student $often;

    private Student $fine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-01 09:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);

        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->often = $this->enrolledStudent($this->school, $this->section);
        $this->fine = $this->enrolledStudent($this->school, $this->section);
        $this->maths = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->english = $this->offering($this->school, $this->section, $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($other, $this->school)->id);

        $this->travelTo('2026-12-10 12:00');
    }

    private function inSchoolDo(callable $callback): mixed
    {
        return app(CurrentSchool::class)->run($this->school, $callback);
    }

    /**
     * @param  array<int, string>  $marks  student id => status
     */
    private function register(ClassOffering $offering, string $date, array $marks, string $status = 'submitted'): void
    {
        $this->inSchoolDo(function () use ($offering, $date, $marks, $status) {
            $session = AttendanceSession::create([
                'academic_year_id' => $offering->academic_year_id,
                'class_offering_id' => $offering->id,
                'attendance_date' => $date,
                'status' => $status,
            ]);
            foreach ($marks as $studentId => $mark) {
                AttendanceRecord::create(['attendance_session_id' => $session->id, 'student_id' => $studentId, 'status' => $mark]);
            }
        });
    }

    private function assignment(ClassOffering $offering, string $due, string $status = 'published'): Assignment
    {
        return $this->inSchoolDo(fn () => Assignment::create([
            'class_offering_id' => $offering->id,
            'title' => 'Work due '.$due,
            'due_at' => $due,
            'max_score' => 10,
            'status' => $status,
        ]));
    }

    private function listFor(User $user, array $query = []): Collection
    {
        return $this->actingInSchool($user, $this->school)
            ->get(route('school.follow-up', $query))
            ->assertOk()
            ->viewData('rows')
            ->keyBy('student_id');
    }

    public function test_lists_students_often_absent_from_submitted_registers(): void
    {
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $day) {
            $this->register($this->maths, $day, [$this->often->id => 'absent', $this->fine->id => 'present']);
        }
        // A day with two absent classes counts once; drafts and excused days do not count.
        $this->register($this->english, '2026-12-03', [$this->often->id => 'absent', $this->fine->id => 'excused']);
        $this->register($this->english, '2026-12-04', [$this->fine->id => 'absent'], 'draft');
        $this->register($this->english, '2026-12-07', [$this->fine->id => 'excused']);
        // Older than 30 days.
        $this->register($this->english, '2026-10-20', [$this->fine->id => 'absent']);

        $rows = $this->listFor($this->admin);

        $this->assertSame([$this->often->id], $rows->keys()->all());
        $this->assertSame(3, $rows[$this->often->id]['absent_days']);
        $this->assertSame(0, $rows[$this->often->id]['rate']);
        $this->assertSame(['absent'], $rows[$this->often->id]['reasons']);

        $this->actingInSchool($this->admin, $this->school)->get(route('school.follow-up'))
            ->assertSee($this->often->fullName())
            ->assertSee(route('school.students.show', $this->often), false)
            ->assertDontSee($this->fine->fullName());

        $this->actingInSchool($this->admin, $this->school)->get('/dashboard')
            ->assertSee(route('school.follow-up'), false);
    }

    public function test_low_attendance_and_late_need_enough_marks(): void
    {
        $days = ['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'];
        foreach ($days as $i => $day) {
            $this->register($this->maths, $day, [
                $this->often->id => $i < 2 ? 'absent' : 'present',
                $this->fine->id => $i < 5 ? 'late' : 'present',
            ]);
        }

        $rows = $this->listFor($this->admin);

        $this->assertSame(80, $rows[$this->often->id]['rate']);
        $this->assertSame(['rate'], $rows[$this->often->id]['reasons']);
        $this->assertSame(['late'], $rows[$this->fine->id]['reasons']);
        $this->assertSame([$this->fine->id], $this->listFor($this->admin, ['reason' => 'late'])->keys()->all());
    }

    public function test_teachers_see_only_what_happened_in_their_own_classes(): void
    {
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $day) {
            $this->register($this->english, $day, [$this->often->id => 'absent']);
        }

        $this->assertCount(1, $this->listFor($this->admin));
        $this->assertCount(0, $this->listFor($this->teacher));

        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $day) {
            $this->register($this->maths, $day, [$this->often->id => 'absent']);
        }

        $this->assertSame([$this->often->id], $this->listFor($this->teacher)->keys()->all());
        $this->actingInSchool($this->teacher, $this->school)->get(route('school.follow-up'))
            ->assertSee('Only your own classes are counted.')
            ->assertDontSee(route('school.students.show', $this->often), false);
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')
            ->assertSee(route('school.follow-up'), false);
    }

    public function test_counts_published_work_that_was_due_and_not_handed_in(): void
    {
        $first = $this->assignment($this->maths, '2026-12-01 23:59');
        $this->assignment($this->maths, '2026-12-08 23:59');
        $this->assignment($this->maths, '2026-12-05 23:59', 'draft');
        $this->assignment($this->maths, '2026-12-20 23:59');
        // Someone handed in the first piece of work.
        $this->inSchoolDo(fn () => AssignmentSubmission::create([
            'assignment_id' => $first->id, 'student_id' => $this->fine->id, 'attempt_number' => 1,
            'text_response' => 'Done', 'submitted_at' => now(), 'status' => 'submitted',
        ]));
        // A student who joined after the due dates is not counted.
        $late = $this->enrolledStudent($this->school, $this->section);

        $rows = $this->listFor($this->teacher);

        $this->assertSame([$this->often->id], $rows->keys()->all());
        $this->assertSame(2, $rows[$this->often->id]['missing']);
        $this->assertSame(['work'], $rows[$this->often->id]['reasons']);
        $this->assertArrayNotHasKey($late->id, $this->listFor($this->admin)->all());
        $this->assertCount(0, $this->listFor($this->memberOf($this->school, SystemRoles::TEACHER)));
    }

    public function test_only_staff_who_oversee_attendance_or_work_see_the_list(): void
    {
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::REGISTRAR), $this->school)
            ->get(route('school.follow-up'))->assertForbidden();
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::PARENT), $this->school)
            ->get(route('school.follow-up'))->assertForbidden();
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::STUDENT), $this->school)
            ->get(route('school.follow-up'))->assertForbidden();
    }
}
