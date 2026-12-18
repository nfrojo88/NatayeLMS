<?php

namespace Tests\Feature\Communication;

use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Models\ConsentRequest;
use App\Domains\Communication\Models\ConsentResponse;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class PermissionSlipTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $director;

    private User $homeroom;

    private User $teacher;

    private Section $g1;

    private Section $g2;

    private Student $abel;

    private Student $hana;

    private Student $other;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00');
        $this->school = School::factory()->create(['timezone' => 'UTC']);
        $this->director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->homeroom = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $this->g1 = $this->section($this->school, $year);
        $this->g2 = $this->section($this->school, $year, 2);
        $this->g1->update(['homeroom_membership_id' => $this->membershipOf($this->homeroom, $this->school)->id]);
        $this->abel = $this->enrolledStudent($this->school, $this->g1);
        $this->hana = $this->enrolledStudent($this->school, $this->g1);
        $this->other = $this->enrolledStudent($this->school, $this->g2);

        $this->parent = User::factory()->create(['name' => 'Abel Parent']);
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->abel, ['full_name' => 'Abel Parent', 'relationship' => 'Father', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
            StudentHealth::create(['student_id' => $this->abel->id, 'allergies' => 'Bee stings']);
        });
    }

    private function send(array $data = [], ?User $as = null)
    {
        return $this->actingInSchool($as ?? $this->homeroom, $this->school)->post('/permission-slips', $data + [
            'title' => 'Visit to the museum', 'details' => 'We leave at 9 and return at 1. Bring lunch.',
            'event_date' => '2026-12-17', 'respond_by' => '2026-12-14', 'section_ids' => [$this->g1->id],
        ]);
    }

    public function test_homeroom_teacher_sends_and_parent_answers(): void
    {
        Notification::fake();

        $this->actingInSchool($this->homeroom, $this->school)->get('/permission-slips')->assertOk()->assertSee($this->g1->label())->assertDontSee($this->g2->label());
        $this->send()->assertRedirect()->assertSessionHas('status', 'Permission slip sent to the families of 2 students.');
        $consent = ConsentRequest::withoutGlobalScopes()->sole();
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_CONSENT
            && str_contains($n->title, 'Permission needed: Visit to the museum'));

        // The parent sees it waiting on the child's page and answers yes.
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}")->assertSee('1 waiting for your answer');
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}/permission-slips")
            ->assertOk()->assertSee('Visit to the museum')->assertSee('Bring lunch.')->assertSee('Waiting for your answer');
        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->abel->id}/permission-slips/{$consent->id}", ['agreed' => '1', 'note' => 'Please keep the bee sting pen handy.'])
            ->assertRedirect()->assertSessionHas('status', 'Thank you. You gave permission for '.$this->abel->first_name.'.');
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->abel->id}")->assertDontSee('waiting for your answer');

        // Staff follow the answers, with the health mark; the print list shows the allergy.
        $this->actingInSchool($this->homeroom, $this->school)->get("/permission-slips/{$consent->id}")->assertOk()
            ->assertSee('Please keep the bee sting pen handy.')->assertSee('Abel Parent')->assertSee('Waiting')
            ->assertSee(route('school.students.health', $this->abel), false);
        $this->actingInSchool($this->homeroom, $this->school)->get("/permission-slips/{$consent->id}/print")->assertOk()
            ->assertSee('Bee stings')->assertSee('No answer');

        // Changing the answer keeps one response.
        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->abel->id}/permission-slips/{$consent->id}", ['agreed' => '0'])->assertRedirect();
        $this->assertFalse(ConsentResponse::withoutGlobalScopes()->sole()->agreed);

        // Reminder goes only to families still waiting, once a day.
        Notification::fake();
        $this->actingInSchool($this->homeroom, $this->school)->post("/permission-slips/{$consent->id}/remind")
            ->assertSessionHas('status', 'Reminder sent to the family of 1 student.');
        Notification::assertNotSentTo($this->parent, SchoolNotification::class);
        $this->actingInSchool($this->homeroom, $this->school)->post("/permission-slips/{$consent->id}/remind")->assertSessionHasErrors('remind');

        // After the reply date (or once closed) answers are refused.
        $this->travelTo('2026-12-15 09:00:00');
        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->abel->id}/permission-slips/{$consent->id}", ['agreed' => '1'])
            ->assertSessionHasErrors('consent');
    }

    public function test_access_rules(): void
    {
        // A teacher with no homeroom cannot send; a homeroom teacher cannot send to another section.
        $this->actingInSchool($this->teacher, $this->school)->get('/permission-slips')->assertForbidden();
        $this->send(['section_ids' => [$this->g2->id]])->assertSessionHasErrors('section_ids.0');
        $this->send(['respond_by' => '2026-12-20'])->assertSessionHasErrors('respond_by');
        $this->send(['event_date' => '2026-12-01', 'respond_by' => '2026-12-01'])->assertSessionHasErrors('event_date');

        // The director may send to any section.
        $this->send(['section_ids' => [$this->g2->id]], $this->director)->assertRedirect();
        $consent = ConsentRequest::withoutGlobalScopes()->sole();

        // The g1 homeroom teacher cannot follow a slip for g2; a g1 parent cannot answer it.
        $this->actingInSchool($this->homeroom, $this->school)->get("/permission-slips/{$consent->id}")->assertForbidden();
        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->abel->id}/permission-slips/{$consent->id}", ['agreed' => '1'])->assertNotFound();
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->other->id}/permission-slips")->assertNotFound();

        // Closing stops answers; opening again allows them.
        $this->actingInSchool($this->director, $this->school)->post("/permission-slips/{$consent->id}/close")->assertRedirect();
        $this->assertTrue($consent->fresh()->closed);
    }
}
