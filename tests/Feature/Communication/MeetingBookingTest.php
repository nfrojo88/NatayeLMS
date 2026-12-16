<?php

namespace Tests\Feature\Communication;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class MeetingBookingTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private User $otherTeacher;

    private User $parent;

    private Student $child;

    private Student $classmate;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2026-12-10 10:00:00');

        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->otherTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        // The other teacher teaches another section only.
        $this->offering($this->school, $this->section($this->school, $year, 2), $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($this->otherTeacher, $this->school)->id);
        $this->child = $this->enrolledStudent($this->school, $section);
        $this->classmate = $this->enrolledStudent($this->school, $section);

        $this->parent = $this->parentOf($this->child);
    }

    private function parentOf(Student $student, bool $verified = true): User
    {
        $user = $this->memberOf($this->school, SystemRoles::PARENT);
        app(CurrentSchool::class)->run($this->school, function () use ($student, $user, $verified) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => $user->name, 'relationship' => 'Mother', 'phone' => '+2519110'.random_int(10000, 99999)]);
            $link->guardian->update(['user_id' => $user->id]);
            $link->update(['verified_at' => $verified ? now() : null, 'can_view_academic' => false]);
        });

        return $user;
    }

    private function offer(User $teacher, array $data = [])
    {
        return $this->actingInSchool($teacher, $this->school)->post('/meetings', $data + [
            'date' => '2026-12-15', 'from' => '14:00', 'to' => '15:00', 'length' => 15, 'location' => 'Room 101',
        ]);
    }

    /** @return Collection<int, MeetingSlot> */
    private function slots(User $teacher)
    {
        $this->inSchool($this->school);

        return MeetingSlot::where('teacher_membership_id', $this->membershipOf($teacher, $this->school)->id)->orderBy('starts_at')->get();
    }

    private function book(User $parent, Student $student, MeetingSlot $slot, string $note = 'Reading at home')
    {
        return $this->actingInSchool($parent, $this->school)->post("/family/{$student->id}/meetings", ['slot' => $slot->id, 'parent_note' => $note]);
    }

    public function test_a_teacher_offers_back_to_back_times_in_the_school_time_zone(): void
    {
        $this->offer($this->teacher)->assertRedirect(route('school.meetings.index'))->assertSessionHasNoErrors();

        $slots = $this->slots($this->teacher);
        $this->assertCount(4, $slots);
        // 14:00 in Addis Ababa is 11:00 UTC.
        $this->assertSame('2026-12-15 11:00', $slots[0]->starts_at->utc()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-15 12:00', $slots[3]->ends_at->utc()->format('Y-m-d H:i'));
        $this->assertSame('Room 101', $slots[0]->location);

        // Overlapping times, the past, too far ahead and too many are refused.
        $this->offer($this->teacher, ['from' => '14:30', 'to' => '15:30'])->assertSessionHasErrors('from');
        $this->offer($this->teacher, ['date' => '2026-12-09'])->assertSessionHasErrors('date');
        $this->offer($this->teacher, ['date' => '2027-03-01'])->assertSessionHasErrors('date');
        $this->offer($this->teacher, ['date' => '2026-12-16', 'from' => '08:00', 'to' => '17:00', 'length' => 10])->assertSessionHasErrors('to');
        $this->assertCount(4, $this->slots($this->teacher));

        $this->actingInSchool($this->teacher, $this->school)->get('/meetings')->assertOk()->assertSee('Room 101');
    }

    public function test_a_parent_books_a_time_with_a_teacher_of_their_child_and_the_teacher_is_told(): void
    {
        $this->offer($this->teacher);
        $this->offer($this->otherTeacher);
        [$first, $second] = $this->slots($this->teacher);

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->child->id}/meetings")
            ->assertOk()
            ->assertSee($this->teacher->name)
            ->assertDontSee($this->otherTeacher->name);

        $this->book($this->parent, $this->child, $first)->assertSessionHasNoErrors();
        $first->refresh();
        $this->assertSame($this->child->id, $first->student_id);
        $this->assertSame('Reading at home', $first->parent_note);
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_MEETING
            && str_contains($n->body, $this->child->first_name) && str_contains($n->body, 'Tue Dec 15, 14:00'));

        // One meeting per teacher and child; another family cannot take the same time.
        $this->book($this->parent, $this->child, $second)->assertSessionHasErrors('slot');
        $this->book($this->parentOf($this->classmate), $this->classmate, $first)->assertSessionHasErrors('slot');
        // Not with a teacher who does not teach the child.
        $this->book($this->parent, $this->child, $this->slots($this->otherTeacher)->first())->assertSessionHasErrors('slot');

        // The teacher sees who booked and why.
        $this->actingInSchool($this->teacher, $this->school)->get('/meetings')
            ->assertSee($this->child->fullName())->assertSee('Reading at home');
        $this->actingInSchool($this->teacher, $this->school)->get('/dashboard')->assertSee($this->child->fullName());
        $this->actingInSchool($this->parent, $this->school)->get('/dashboard')->assertSee(route('family.meetings', $this->child), false);
    }

    public function test_parents_cancel_up_to_an_hour_before_and_teachers_cancel_with_a_reason(): void
    {
        $this->offer($this->teacher);
        [$first, $second] = $this->slots($this->teacher);
        $this->book($this->parent, $this->child, $first);

        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->child->id}/meetings/{$first->id}/cancel")->assertSessionHasNoErrors();
        $this->assertNull($first->refresh()->student_id);
        $this->assertNull($first->parent_note);
        Notification::assertSentTo($this->teacher, SchoolNotification::class, fn ($n) => $n->title === 'Meeting cancelled');

        // The teacher cancels a booked time: a reason is needed and the family is told.
        $this->book($this->parent, $this->child, $second);
        $this->actingInSchool($this->teacher, $this->school)->post("/meetings/{$second->id}/withdraw")->assertSessionHasErrors('cancel_reason');
        $this->actingInSchool($this->teacher, $this->school)->post("/meetings/{$second->id}/withdraw", ['cancel_reason' => 'I am at a training'])->assertSessionHasNoErrors();
        $this->assertNotNull($second->refresh()->cancelled_at);
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => str_contains($n->body, 'I am at a training'));
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->child->id}/meetings")->assertSee('I am at a training');

        // A free time is simply removed; another teacher's time cannot be touched.
        $this->actingInSchool($this->otherTeacher, $this->school)->post("/meetings/{$first->id}/withdraw")->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->post("/meetings/{$first->id}/withdraw")->assertSessionHasNoErrors();
        $this->assertModelMissing($first);

        // Less than an hour before the start, the family can no longer book or cancel.
        $third = $this->slots($this->teacher)->firstWhere('cancelled_at', null);
        $this->book($this->parent, $this->child, $third)->assertSessionHasNoErrors();
        $this->travelTo($third->starts_at->subMinutes(30));
        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->child->id}/meetings/{$third->id}/cancel")->assertSessionHasErrors('slot');
    }

    public function test_only_verified_guardians_and_teaching_staff_reach_the_pages(): void
    {
        $this->offer($this->teacher);
        $slot = $this->slots($this->teacher)->first();

        $unverified = $this->parentOf($this->classmate, verified: false);
        $this->actingInSchool($unverified, $this->school)->get("/family/{$this->classmate->id}/meetings")->assertNotFound();
        $this->book($unverified, $this->classmate, $slot)->assertNotFound();
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->classmate->id}/meetings")->assertNotFound();

        $this->actingInSchool($this->parent, $this->school)->get('/meetings')->assertForbidden();
        $this->actingInSchool($this->memberOf($this->school, SystemRoles::REGISTRAR), $this->school)->get('/meetings')->assertForbidden();
        $this->assertNull($slot->refresh()->student_id);
    }
}
