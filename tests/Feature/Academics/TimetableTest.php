<?php

namespace Tests\Feature\Academics;

use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class TimetableTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
    }

    private function add($section, $offering, string $start, string $end, ?string $room = null, int $day = 1)
    {
        return $this->actingInSchool($this->director, $this->school)->post("/timetable/sections/{$section->id}", [
            'class_offering_id' => $offering->id, 'day_of_week' => $day, 'starts_at' => $start, 'ends_at' => $end, 'room' => $room,
        ]);
    }

    public function test_clashes_for_section_teacher_and_room_are_refused(): void
    {
        $teacher = $this->membershipOf($this->memberOf($this->school, SystemRoles::TEACHER), $this->school);
        $year = $this->currentYear($this->school);
        $a = $this->section($this->school, $year, 1, 'A');
        $b = $this->section($this->school, $year, 1, 'B');
        $math = $this->subject($this->school);
        $english = $this->subject($this->school, 'English', 'ENG');
        $mathA = $this->offering($this->school, $a, $math, $teacher->id);
        $englishA = $this->offering($this->school, $a, $english);
        $mathB = $this->offering($this->school, $b, $math, $teacher->id);
        $englishB = $this->offering($this->school, $b, $english);

        $this->add($a, $mathA, '08:00', '08:45', '101')->assertSessionHasNoErrors();

        // Same section, overlapping time.
        $this->add($a, $englishA, '08:30', '09:15')->assertSessionHasErrors('starts_at');
        // Same teacher in another section.
        $this->add($b, $mathB, '08:15', '09:00')->assertSessionHasErrors('starts_at');
        // Same room.
        $this->add($b, $englishB, '08:00', '08:45', '101')->assertSessionHasErrors('room');
        // Back-to-back periods and other days are fine.
        $this->add($a, $englishA, '08:45', '09:30')->assertSessionHasNoErrors();
        $this->add($b, $mathB, '08:00', '08:45', null, 2)->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame(3, TimetableEntry::count());
    }

    public function test_period_must_end_after_it_starts(): void
    {
        $section = $this->section($this->school, $this->currentYear($this->school));
        $offering = $this->offering($this->school, $section, $this->subject($this->school));

        $this->add($section, $offering, '10:00', '09:00')->assertSessionHasErrors('ends_at');
    }

    public function test_an_offering_of_another_section_is_refused(): void
    {
        $year = $this->currentYear($this->school);
        $a = $this->section($this->school, $year, 1, 'A');
        $b = $this->section($this->school, $year, 1, 'B');
        $offeringB = $this->offering($this->school, $b, $this->subject($this->school));

        $this->add($a, $offeringB, '08:00', '08:45')->assertSessionHasErrors('class_offering_id');
    }

    public function test_teacher_can_view_but_not_edit_timetables(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $section = $this->section($this->school, $this->currentYear($this->school));

        $this->actingInSchool($teacher, $this->school)->get("/timetable/sections/{$section->id}")->assertOk();
        $this->actingInSchool($teacher, $this->school)->post("/timetable/sections/{$section->id}", [])->assertForbidden();
    }
}
