<?php

namespace Tests\Feature\Academics;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Cover;
use App\Domains\Timetable\Models\CoverAssignment;
use App\Domains\Timetable\Models\StaffAbsence;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class CoverLessonTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $director;

    private User $away;

    private User $busy;

    private User $free;

    private User $laterOnly;

    private TimetableEntry $maths;

    private User $studentUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00'); // a Thursday
        // Not UTC, so absence days are compared as dates, not instants.
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->away = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->busy = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->free = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->laterOnly = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->away->update(['name' => 'Almaz Away']);
        $this->free->update(['name' => 'Fikru Free']);
        $this->busy->update(['name' => 'Bekele Busy']);
        $this->laterOnly->update(['name' => 'Lemlem Later']);

        $year = $this->currentYear($this->school);
        $g1 = $this->section($this->school, $year);
        $g2 = $this->section($this->school, $year, 2);
        $mathsOffering = $this->offering($this->school, $g1, $this->subject($this->school), $this->id($this->away));
        $english = $this->offering($this->school, $g2, $this->subject($this->school, 'English', 'ENG'), $this->id($this->busy));
        $science = $this->offering($this->school, $g2, $this->subject($this->school, 'Science', 'SCI'), $this->id($this->laterOnly));

        $this->maths = $this->period($year, $mathsOffering, 4, '08:00', '08:45', 'R1');
        $this->period($year, $mathsOffering, 5, '10:00', '10:45');
        $this->period($year, $english, 4, '08:15', '09:00');
        $this->period($year, $science, 4, '09:00', '09:45');

        $this->studentUser = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $g1, $this->studentUser);
    }

    private function id(User $user): int
    {
        return $this->membershipOf($user, $this->school)->id;
    }

    private function period(AcademicYear $year, ClassOffering $offering, int $day, string $from, string $to, ?string $room = null): TimetableEntry
    {
        return app(CurrentSchool::class)->run($this->school, fn () => TimetableEntry::create([
            'academic_year_id' => $year->id, 'section_id' => $offering->section_id, 'class_offering_id' => $offering->id,
            'day_of_week' => $day, 'starts_at' => $from, 'ends_at' => $to, 'subject_id' => $offering->subject_id,
            'teacher_membership_id' => $offering->teacher_membership_id, 'room' => $room,
        ]));
    }

    private function recordAbsence(array $data = [])
    {
        return $this->actingInSchool($this->director, $this->school)->post('/cover', $data + [
            'membership_id' => $this->id($this->away), 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-11', 'reason' => 'illness',
        ]);
    }

    public function test_absence_lists_missed_periods_and_free_teachers(): void
    {
        $this->actingInSchool($this->director, $this->school)->get('/cover')->assertOk()->assertSee('Record an absence');
        $this->recordAbsence()->assertRedirect();
        $absence = StaffAbsence::withoutGlobalScopes()->sole();

        $page = $this->actingInSchool($this->director, $this->school)->get("/cover/{$absence->id}")->assertOk()
            ->assertSee('2 periods missed')->assertSee('Thu, Dec 10')->assertSee('Fri, Dec 11');

        // At 08:00–08:45 on Thursday: Bekele teaches English (08:15), so is not offered; Lemlem only teaches at 09:00.
        $free = app(CurrentSchool::class)->run($this->school, fn () => app(Cover::class)->freeTeachers($absence->starts_on, $this->maths));
        $this->assertSame(['Fikru Free', 'Lemlem Later'], $free->pluck('user.name')->all());
        $page->assertSee('Fikru Free');

        // Overlapping absences and overlong ones are refused.
        $this->recordAbsence(['starts_on' => '2026-12-11', 'ends_on' => '2026-12-14'])->assertSessionHasErrors('starts_on');
        $this->recordAbsence(['membership_id' => $this->id($this->free), 'starts_on' => '2026-12-10', 'ends_on' => '2027-01-20'])->assertSessionHasErrors('ends_on');
        $this->recordAbsence(['membership_id' => $this->id($this->free), 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-02'])->assertSessionHasErrors('starts_on');

        // A teacher who is away is not offered as cover.
        $this->recordAbsence(['membership_id' => $this->id($this->free), 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-10'])->assertRedirect();
        $free = app(CurrentSchool::class)->run($this->school, fn () => app(Cover::class)->freeTeachers($absence->starts_on, $this->maths));
        $this->assertSame(['Lemlem Later'], $free->pluck('user.name')->all());
    }

    public function test_assigning_cover_notifies_and_shows_on_timetables(): void
    {
        Notification::fake();
        $this->recordAbsence()->assertRedirect();
        $absence = StaffAbsence::withoutGlobalScopes()->sole();
        $key = Cover::key($this->maths->id, '2026-12-10');

        // A busy teacher is refused.
        $this->actingInSchool($this->director, $this->school)->put("/cover/{$absence->id}", ['cover' => [$key => $this->id($this->busy)]])
            ->assertSessionHasErrors('cover');

        $this->actingInSchool($this->director, $this->school)->put("/cover/{$absence->id}", ['cover' => [$key => $this->id($this->free)]])
            ->assertRedirect()->assertSessionHas('status', '1 cover saved. The teacher has been told.');
        $this->assertSame($this->id($this->free), CoverAssignment::withoutGlobalScopes()->sole()->cover_membership_id);
        Notification::assertSentTo($this->free, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_COVER
            && $n->title === 'Cover: Mathematics · Grade 1 A' && str_contains($n->body, 'Thu Dec 10, 08:00–08:45, room R1. Almaz Away is away.'));

        // Saving again changes nothing.
        $this->actingInSchool($this->director, $this->school)->put("/cover/{$absence->id}", ['cover' => [$key => $this->id($this->free)]])
            ->assertSessionHas('status', 'Nothing changed.');

        // The cover teacher sees it on their timetable; the absent teacher sees they are away.
        $this->actingInSchool($this->free, $this->school)->get('/my-timetable')->assertOk()
            ->assertSee('Cover')->assertSee('Mathematics')->assertSee('for Almaz Away', false)->assertDontSee('No timetable yet');
        $this->actingInSchool($this->away, $this->school)->get('/my-timetable')->assertSee('You are recorded as away on this day.');

        // Students see the cover teacher; Friday's period is still uncovered.
        $this->actingInSchool($this->studentUser, $this->school)->get('/my-timetable')
            ->assertSee('Teacher away · cover: Fikru Free')->assertSee('Teacher away');
        Sanctum::actingAs($this->studentUser);
        $json = $this->withHeader('X-School-Id', (string) $this->school->id)->getJson('/api/v1/student/timetable')->assertOk()->json('data');
        $thursday = collect($json)->firstWhere('date', '2026-12-10');
        $this->assertTrue($thursday['periods'][0]['teacher_away']);
        $this->assertSame('Fikru Free', $thursday['periods'][0]['cover_teacher']);

        // The cover sheet for the day.
        $this->actingInSchool($this->director, $this->school)->get('/cover/sheet?date=2026-12-11')->assertOk()
            ->assertSee('Almaz Away')->assertSee('Not covered');
        $this->actingInSchool($this->director, $this->school)->get('/cover/sheet?date=2026-12-10')->assertOk()
            ->assertSee('Fikru Free')->assertDontSee('Not covered');

        // Clearing the choice removes the cover; removing the absence removes everything.
        $this->actingInSchool($this->director, $this->school)->put("/cover/{$absence->id}", ['cover' => [$key => '']])->assertRedirect();
        $this->assertSame(0, CoverAssignment::withoutGlobalScopes()->count());
        $this->actingInSchool($this->director, $this->school)->delete("/cover/{$absence->id}")->assertRedirect('/cover');
        $this->assertSame(0, StaffAbsence::withoutGlobalScopes()->count());
    }

    public function test_only_timetable_managers(): void
    {
        $this->actingInSchool($this->free, $this->school)->get('/cover')->assertForbidden();
        $this->actingInSchool($this->free, $this->school)->post('/cover', [])->assertForbidden();
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get('/cover/sheet')->assertForbidden();
    }
}
