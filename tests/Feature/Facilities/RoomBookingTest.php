<?php

namespace Tests\Feature\Facilities;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Facilities\Models\Room;
use App\Domains\Facilities\Models\RoomBooking;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Domains\Timetable\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class RoomBookingTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $director;

    private User $teacher;

    private User $teacher2;

    private Room $lab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00'); // a Thursday, 10:00 in Addis Ababa
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher->update(['name' => 'Almaz Teacher']);
        $this->teacher2 = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher2->update(['name' => 'Dawit Teacher']);

        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $offering = $this->offering($this->school, $section, $this->subject($this->school, 'Chemistry', 'CHEM'), $this->membershipOf($this->teacher2, $this->school)->id);
        $this->lab = app(CurrentSchool::class)->run($this->school, function () use ($year, $offering) {
            // Chemistry in the lab on Mondays, 08:00–08:45.
            TimetableEntry::create([
                'academic_year_id' => $year->id, 'section_id' => $offering->section_id, 'class_offering_id' => $offering->id,
                'day_of_week' => 1, 'starts_at' => '08:00', 'ends_at' => '08:45', 'subject_id' => $offering->subject_id,
                'teacher_membership_id' => $offering->teacher_membership_id, 'room' => 'Science lab',
            ]);

            return Room::create(['name' => 'Science lab', 'capacity' => 30]);
        });
    }

    private function book(User $user, array $data = [])
    {
        return $this->actingInSchool($user, $this->school)->post("/rooms/{$this->lab->id}/bookings", $data + [
            'booked_on' => '2026-12-14', 'starts_at' => '10:00', 'ends_at' => '11:00', 'purpose' => 'Plant experiment',
        ]);
    }

    public function test_staff_book_rooms_without_clashes(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/rooms')->assertOk()->assertSee('Science lab')->assertDontSee('New room');
        $this->book($this->teacher)->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(1, RoomBooking::withoutGlobalScopes()->count());

        // Overlaps another booking, a timetabled lesson, the past, and back-to-front times.
        $this->book($this->teacher2, ['starts_at' => '10:30', 'ends_at' => '11:30'])
            ->assertSessionHasErrors(['starts_at' => 'Science lab is already booked 10:00–11:00 by Almaz Teacher.']);
        $this->book($this->teacher2, ['starts_at' => '08:30', 'ends_at' => '09:00'])->assertSessionHasErrors('starts_at');
        $this->book($this->teacher2, ['booked_on' => '2026-12-09'])->assertSessionHasErrors('booked_on');
        $this->book($this->teacher2, ['booked_on' => '2026-12-10', 'starts_at' => '08:00', 'ends_at' => '09:00'])->assertSessionHasErrors('ends_at');
        $this->book($this->teacher2, ['starts_at' => '12:00', 'ends_at' => '11:00'])->assertSessionHasErrors('ends_at');
        $this->book($this->teacher2, ['booked_on' => '2027-03-01'])->assertSessionHasErrors('booked_on');

        // Straight after is fine.
        $this->book($this->teacher2, ['starts_at' => '11:00', 'ends_at' => '12:00', 'purpose' => 'Revision'])->assertSessionHasNoErrors();

        $this->actingInSchool($this->teacher, $this->school)->get("/rooms/{$this->lab->id}?week=2026-12-14")->assertOk()
            ->assertSeeInOrder(['08:00–08:45', 'Grade 1 A Chemistry', '10:00–11:00', 'Plant experiment', 'Almaz Teacher', '11:00–12:00', 'Revision']);

        // The week starts on Monday in Amharic too, from any day in it.
        $this->teacher->forceFill(['locale' => 'am'])->save();
        $this->actingInSchool($this->teacher, $this->school)->get("/rooms/{$this->lab->id}?week=2026-12-20")->assertOk()
            ->assertSee('week=2026-12-07', false)->assertSee('week=2026-12-21', false);
    }

    public function test_cancelling_and_managing_rooms(): void
    {
        Notification::fake();
        $this->book($this->teacher);
        $booking = RoomBooking::withoutGlobalScopes()->sole();

        // Another teacher cannot cancel it; the director can, with a reason, and the teacher is told.
        $this->actingInSchool($this->teacher2, $this->school)->post("/rooms/bookings/{$booking->id}/cancel")->assertForbidden();
        $this->actingInSchool($this->director, $this->school)->post("/rooms/bookings/{$booking->id}/cancel")->assertSessionHasErrors('cancel_reason');
        $this->actingInSchool($this->director, $this->school)->post("/rooms/bookings/{$booking->id}/cancel", ['cancel_reason' => 'Exams in the lab'])
            ->assertSessionHas('status', 'Booking cancelled.');
        $this->assertNotNull($booking->refresh()->cancelled_at);
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn (SchoolNotification $n) => $n->kind === SchoolNotification::KIND_ROOM
            && str_contains($n->body, 'Reason: Exams in the lab'));

        // The slot is free again; the teacher cancels their own booking without a reason.
        $this->book($this->teacher2)->assertSessionHasNoErrors();
        $own = RoomBooking::withoutGlobalScopes()->whereNull('cancelled_at')->sole();
        $this->actingInSchool($this->teacher2, $this->school)->post("/rooms/bookings/{$own->id}/cancel")->assertSessionHas('status', 'Booking cancelled.');
        Notification::assertSentToTimes($this->teacher2, SchoolNotification::class, 0);

        // Only the director manages rooms; a closed room cannot be booked.
        $this->actingInSchool($this->teacher, $this->school)->post('/rooms', ['name' => 'Hall'])->assertForbidden();
        $this->actingInSchool($this->director, $this->school)->post('/rooms', ['name' => 'Science lab'])->assertSessionHasErrors('name');
        $this->actingInSchool($this->director, $this->school)->post('/rooms', ['name' => 'Main hall', 'capacity' => 300])->assertSessionHasNoErrors();
        $this->actingInSchool($this->director, $this->school)->put("/rooms/{$this->lab->id}", ['name' => 'Science lab'])->assertSessionHasNoErrors();
        $this->assertFalse($this->lab->refresh()->is_active);
        $this->book($this->teacher, ['starts_at' => '13:00', 'ends_at' => '14:00'])->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->get('/rooms')->assertSee('Main hall')->assertDontSee('Science lab');
    }

    public function test_students_and_parents_cannot_book(): void
    {
        $student = $this->memberOf($this->school, SystemRoles::STUDENT);
        $parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($student, $this->school)->get('/rooms')->assertForbidden();
        $this->book($parent)->assertForbidden();
    }
}
