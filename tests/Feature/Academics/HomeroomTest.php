<?php

namespace Tests\Feature\Academics;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class HomeroomTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    private User $homeroom;

    private User $mathsTeacher;

    private Section $section;

    private ClassOffering $english;

    private Student $abel;

    private Student $hana;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 12:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa', 'settings_json' => ['messaging_enabled' => true]]);
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->homeroom = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->mathsTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $englishTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);

        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->mathsTeacher, $this->school)->id);
        $this->english = $this->offering($this->school, $this->section, $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($englishTeacher, $this->school)->id);
        $this->abel = $this->enrolledStudent($this->school, $this->section);
        $this->hana = $this->enrolledStudent($this->school, $this->section);

        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->abel, ['full_name' => 'Parent of Abel', 'relationship' => 'Mother', 'phone' => '+251911000010']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function assign(?User $teacher, ?User $as = null)
    {
        return $this->actingInSchool($as ?? $this->admin, $this->school)->put("/academics/sections/{$this->section->id}/homeroom", [
            'homeroom_membership_id' => $teacher ? $this->membershipOf($teacher, $this->school)->id : null,
        ]);
    }

    private function register(ClassOffering $offering, string $date, array $marks): void
    {
        app(CurrentSchool::class)->run($this->school, function () use ($offering, $date, $marks) {
            $session = AttendanceSession::create(['academic_year_id' => $offering->academic_year_id, 'class_offering_id' => $offering->id, 'attendance_date' => $date, 'status' => 'submitted']);
            foreach ($marks as $id => $status) {
                AttendanceRecord::create(['attendance_session_id' => $session->id, 'student_id' => $id, 'status' => $status]);
            }
        });
    }

    public function test_the_school_chooses_a_homeroom_teacher_from_its_teachers(): void
    {
        $this->assign($this->homeroom)->assertSessionHasNoErrors();
        $this->assertSame($this->membershipOf($this->homeroom, $this->school)->id, $this->section->refresh()->homeroom_membership_id);
        $this->actingInSchool($this->mathsTeacher, $this->school)->get("/academics/sections/{$this->section->id}")->assertSee($this->homeroom->name);

        $this->assign($this->memberOf($this->school, SystemRoles::REGISTRAR))->assertSessionHasErrors('homeroom_membership_id');
        $this->assign($this->mathsTeacher, $this->mathsTeacher)->assertForbidden();
        $this->assign(null)->assertSessionHasNoErrors();
        $this->assertNull($this->section->refresh()->homeroom_membership_id);

        // A section without one is a data check for the school.
        $checks = $this->actingInSchool($this->admin, $this->school)->get('/data-checks')->viewData('checks');
        $this->assertSame(1, collect($checks)->firstWhere('key', 'sections_without_homeroom')['count']);
    }

    public function test_the_homeroom_page_follows_every_subject_of_the_section(): void
    {
        $this->actingInSchool($this->homeroom, $this->school)->get('/homeroom')->assertForbidden();
        $this->assign($this->homeroom);

        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $day) {
            $this->register($this->english, $day, [$this->abel->id => 'absent', $this->hana->id => 'present']);
        }
        $this->register($this->english, '2026-12-10', [$this->abel->id => 'absent', $this->hana->id => 'present']);

        $response = $this->actingInSchool($this->homeroom, $this->school)->get('/homeroom')->assertOk()
            ->assertSee($this->abel->fullName())
            ->assertSee('Absent in 1 class')
            ->assertSee('None verified');
        $figures = $response->viewData('views')->first()['figures'];
        $this->assertSame(4, $figures[$this->abel->id]['absent_days']);
        $this->assertSame(['absent'], $figures[$this->abel->id]['reasons']);
        $this->assertSame([], $figures[$this->hana->id]['reasons']);

        // The follow-up list counts the whole section for its homeroom teacher, but not for a subject teacher.
        $this->assertSame([$this->abel->id], $this->actingInSchool($this->homeroom, $this->school)->get('/follow-up')->viewData('rows')->pluck('student_id')->all());
        $this->assertCount(0, $this->actingInSchool($this->mathsTeacher, $this->school)->get('/follow-up')->viewData('rows'));

        $this->actingInSchool($this->homeroom, $this->school)->get('/dashboard')->assertSee(route('school.homeroom'), false);
        $this->actingInSchool($this->mathsTeacher, $this->school)->get('/homeroom')->assertForbidden();
    }

    public function test_families_see_and_can_reach_the_homeroom_teacher(): void
    {
        $this->assign($this->homeroom);

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}")
            ->assertSee('Homeroom teacher: '.$this->homeroom->name);

        // Messages, both ways.
        $this->actingInSchool($this->parent, $this->school)->get("/messages/new?student={$this->abel->id}")
            ->assertSee($this->homeroom->name)->assertSee('Homeroom teacher');
        $this->actingInSchool($this->homeroom, $this->school)->get("/messages/new?student={$this->abel->id}")
            ->assertSee(e($this->parent->name), false);

        // Meetings: the homeroom teacher is listed first.
        $teachers = $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}/meetings")->assertOk()->viewData('teachers');
        $this->assertSame($this->membershipOf($this->homeroom, $this->school)->id, $teachers->first()->id);
        $this->assertSame('Homeroom teacher', $teachers->first()->subjects);
        $this->assertCount(3, $teachers);
    }
}
