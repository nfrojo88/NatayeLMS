<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\EarlyDeparture;
use App\Domains\People\Models\PickupContact;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class PickupTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private Section $section;

    private Student $student;

    private User $parent;

    private User $homeroom;

    private StudentGuardian $link;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 08:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->section = $this->section($this->school, $this->currentYear($this->school));
        $this->homeroom = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->section->update(['homeroom_membership_id' => $this->membershipOf($this->homeroom, $this->school)->id]);
        $this->student = $this->enrolledStudent($this->school, $this->section);

        $this->parent = User::factory()->create(['name' => 'Tigist Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $this->link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $this->link->guardian->update(['user_id' => $this->parent->id]);
            $this->link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function asParent()
    {
        return $this->actingInSchool($this->parent, $this->school);
    }

    public function test_parent_keeps_the_list_and_staff_see_it(): void
    {
        $this->asParent()->get("/family/{$this->student->id}")->assertSee(route('family.pickup', $this->student), false);
        $this->asParent()->get("/family/{$this->student->id}/pickup")->assertOk()->assertSee('Tigist Parent')->assertSee('Parent / guardian');

        $this->asParent()->post("/family/{$this->student->id}/pickup", ['full_name' => 'Almaz Bekele', 'relationship' => 'Aunt', 'phone' => '+251 911 222 333'])
            ->assertSessionHas('status', 'Added to the pickup list.');
        $this->asParent()->post("/family/{$this->student->id}/pickup", ['full_name' => 'X', 'relationship' => 'Friend', 'phone' => 'call me'])
            ->assertSessionHasErrors('phone');

        for ($i = 2; $i <= PickupContact::MAX_PER_STUDENT; $i++) {
            $this->asParent()->post("/family/{$this->student->id}/pickup", ['full_name' => "Person {$i}", 'relationship' => 'Friend', 'phone' => '0911000000']);
        }
        $this->asParent()->post("/family/{$this->student->id}/pickup", ['full_name' => 'One too many', 'relationship' => 'Friend', 'phone' => '0911000000'])
            ->assertSessionHasErrors('full_name');
        $this->assertSame(PickupContact::MAX_PER_STUDENT, PickupContact::withoutGlobalScopes()->count());

        $aunt = PickupContact::withoutGlobalScopes()->where('full_name', 'Almaz Bekele')->sole();
        $this->actingInSchool($this->homeroom, $this->school)->get("/students/{$this->student->id}/pickup")
            ->assertOk()->assertSee('Almaz Bekele')->assertSee('+251 911 222 333')
            ->assertDontSee(route('school.students.pickup.contacts.destroy', [$this->student, $aunt]), false);
        $this->actingInSchool($this->homeroom, $this->school)->get("/students/pickup-list/{$this->section->id}")
            ->assertOk()->assertSee('Almaz Bekele')->assertSee('Tigist Parent');

        // A teacher of another class, or another parent, may not look.
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($other, $this->school)->get("/students/{$this->student->id}/pickup")->assertForbidden();
        $this->actingInSchool($other, $this->school)->get("/students/pickup-list/{$this->section->id}")->assertForbidden();
        $stranger = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/pickup")->assertNotFound();
        $this->actingInSchool($stranger, $this->school)->delete("/family/{$this->student->id}/pickup/{$aunt->id}")->assertNotFound();

        $this->asParent()->delete("/family/{$this->student->id}/pickup/{$aunt->id}")->assertSessionHas('status', 'Removed from the pickup list.');
        $this->assertFalse(PickupContact::withoutGlobalScopes()->whereKey($aunt->id)->exists());
    }

    public function test_homeroom_teacher_records_early_leave_and_family_is_told(): void
    {
        Notification::fake();
        $aunt = app(CurrentSchool::class)->run($this->school, fn () => PickupContact::create([
            'student_id' => $this->student->id, 'full_name' => 'Almaz Bekele', 'relationship' => 'Aunt', 'phone' => '0911222333', 'added_by_user_id' => $this->parent->id,
        ]));
        $url = "/students/{$this->student->id}/pickup/departures";
        $teacher = $this->actingInSchool($this->homeroom, $this->school);

        $teacher->post($url, ['contact' => "c:{$aunt->id}", 'reason' => 'Dentist appointment', 'time' => '10:30'])
            ->assertSessionHas('status', "{$this->student->first_name} left with Almaz Bekele. The family has been told.");
        $departure = EarlyDeparture::withoutGlobalScopes()->sole();
        $this->assertTrue($departure->on_pickup_list);
        $this->assertSame('2026-12-10 07:30:00', $departure->left_at->utc()->format('Y-m-d H:i:s'));
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_ATTENDANCE
            && str_ends_with($n->title, ': Left school early') && $n->body === 'Collected by Almaz Bekele at 10:30. Reason: Dentist appointment');

        $teacher->post($url, ['contact' => "g:{$this->link->id}", 'reason' => 'Feeling unwell'])->assertSessionHasNoErrors();
        $this->assertSame('Tigist Parent', EarlyDeparture::withoutGlobalScopes()->latest('id')->first()->collected_by);

        // Someone not on the list needs a phone check with a parent first.
        $teacher->post($url, ['contact' => 'other', 'other_name' => 'Dawit Neighbour', 'reason' => 'Family emergency'])->assertSessionHasErrors('checked');
        $teacher->post($url, ['contact' => 'c:99999', 'reason' => 'x'])->assertSessionHasErrors('contact');
        $teacher->post($url, ['contact' => 'other', 'other_name' => 'Dawit Neighbour', 'checked' => '1', 'reason' => 'Family emergency'])->assertSessionHasNoErrors();
        $this->assertFalse(EarlyDeparture::withoutGlobalScopes()->latest('id')->first()->on_pickup_list);
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => str_ends_with($n->body, '(not on the pickup list)'));
        $this->assertSame(3, EarlyDeparture::withoutGlobalScopes()->count());

        $this->asParent()->get("/family/{$this->student->id}/pickup")->assertSee('Dentist appointment')->assertSee('Dawit Neighbour');

        // Another teacher may not record; a registrar may, and may edit the list.
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($other, $this->school)->post($url, ['contact' => "c:{$aunt->id}", 'reason' => 'x'])->assertForbidden();
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get("/students/{$this->student->id}")->assertSee(route('school.students.pickup', $this->student), false);
        $this->actingInSchool($registrar, $this->school)->post("/students/{$this->student->id}/pickup/contacts", ['full_name' => 'Kebede Driver', 'relationship' => 'Driver', 'phone' => '0911444555'])
            ->assertSessionHas('status', 'Added to the pickup list.');
        $this->actingInSchool($this->homeroom, $this->school)->post("/students/{$this->student->id}/pickup/contacts", ['full_name' => 'Y', 'relationship' => 'Y', 'phone' => '0911444555'])
            ->assertForbidden();
    }
}
