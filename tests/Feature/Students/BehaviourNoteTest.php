<?php

namespace Tests\Feature\Students;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Behaviour;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class BehaviourNoteTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private User $homeroom;

    private User $otherTeacher;

    private ClassOffering $maths;

    private Section $section;

    private User $studentUser;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 15:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->homeroom = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->otherTeacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->section->update(['homeroom_membership_id' => $this->membershipOf($this->homeroom, $this->school)->id]);
        $this->maths = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->offering($this->school, $this->section($this->school, $year, 2), $this->subject($this->school, 'English', 'ENG'), $this->membershipOf($this->otherTeacher, $this->school)->id);
        $this->studentUser = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $this->section, $this->studentUser);

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function note(array $data = [], ?User $as = null)
    {
        return $this->actingInSchool($as ?? $this->teacher, $this->school)->post("/classes/{$this->maths->id}/behaviour", $data + [
            'student_id' => $this->student->id, 'kind' => 'praise', 'category' => 'kindness',
            'noted_on' => '2026-12-10', 'note' => 'Helped a classmate with fractions.',
        ]);
    }

    public function test_class_teacher_records_a_staff_only_note(): void
    {
        Notification::fake();

        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}")
            ->assertSee(route('school.classes.behaviour', $this->maths), false);
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}/behaviour")
            ->assertOk()->assertSee($this->student->fullName());

        $this->note()->assertRedirect()->assertSessionHas('status', 'Note saved. Only staff can see it.');

        $note = BehaviourNote::withoutGlobalScopes()->sole();
        $this->assertSame($this->maths->id, $note->class_offering_id);
        $this->assertFalse($note->shared_with_family);
        Notification::assertNothingSent();
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->maths->id}/behaviour")
            ->assertOk()->assertSee('Helped a classmate')->assertSee('Delete this note?');

        // Families and the student do not see a staff-only note.
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/notes")
            ->assertOk()->assertDontSee('Helped a classmate');
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/notes')
            ->assertOk()->assertDontSee('Helped a classmate');

        // The homeroom teacher and staff with students.view read it on the student's page.
        $this->actingInSchool($this->homeroom, $this->school)->get("/students/{$this->student->id}/behaviour")
            ->assertOk()->assertSee('Helped a classmate')->assertSee('Staff only');
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get("/students/{$this->student->id}/behaviour")
            ->assertOk()->assertSee('Helped a classmate')->assertDontSee('Add a note');
        $this->actingInSchool($registrar, $this->school)->get("/students/{$this->student->id}")
            ->assertSee(route('school.students.behaviour', $this->student), false);
    }

    public function test_shared_note_notifies_student_and_family(): void
    {
        Notification::fake();

        $this->note(['kind' => 'concern', 'category' => 'homework', 'note' => 'Homework missing three days in a row.', 'shared_with_family' => '1'])
            ->assertSessionHas('status', 'Note saved and shared with the family.');

        Notification::assertSentTo($this->studentUser, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_BEHAVIOUR
            && str_starts_with($n->title, 'A note from') && str_contains($n->body, 'Homework: Homework missing'));
        // Every verified link sees notes, as with attendance (no academic access needed).
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_BEHAVIOUR);

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertSee(route('family.behaviour', $this->student), false);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/notes")
            ->assertOk()->assertSee('Homework missing three days in a row.')->assertSee('Concern');
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/notes')
            ->assertOk()->assertSee('Homework missing three days in a row.');

        $stranger = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $stranger);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/notes")->assertNotFound();
    }

    public function test_who_may_write_and_rules(): void
    {
        // The homeroom teacher may write from the student's page.
        $this->actingInSchool($this->homeroom, $this->school)->post("/students/{$this->student->id}/behaviour", [
            'kind' => 'praise', 'category' => 'leadership', 'noted_on' => '2026-12-09', 'note' => 'Led the class clean-up.',
        ])->assertRedirect("/students/{$this->student->id}/behaviour");

        // A teacher who does not teach the section may not.
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/students/{$this->student->id}/behaviour")->assertForbidden();
        $this->actingInSchool($this->otherTeacher, $this->school)->post("/students/{$this->student->id}/behaviour", [
            'kind' => 'praise', 'category' => 'effort', 'noted_on' => '2026-12-09', 'note' => 'x',
        ])->assertForbidden();
        $this->note(as: $this->otherTeacher)->assertForbidden();

        // Future days, old days, unknown categories and students outside the class are refused.
        $this->note(['noted_on' => '2026-12-11'])->assertSessionHasErrors('noted_on');
        $this->note(['noted_on' => '2026-09-01'])->assertSessionHasErrors('noted_on');
        $this->note(['category' => 'nonsense'])->assertSessionHasErrors('category');
        $outsider = $this->enrolledStudent($this->school, Section::withoutGlobalScopes()->where('id', '!=', $this->section->id)->first());
        $this->note(['student_id' => $outsider->id])->assertSessionHasErrors('student_id');

        $this->assertSame(1, BehaviourNote::withoutGlobalScopes()->count());

        // The academic director (behaviour.manage) may write for any student.
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->actingInSchool($director, $this->school)->post("/students/{$outsider->id}/behaviour", [
            'kind' => 'concern', 'category' => 'uniform', 'noted_on' => '2026-12-10', 'note' => 'No uniform today.',
        ])->assertRedirect();
        $this->assertSame(2, BehaviourNote::withoutGlobalScopes()->count());
    }

    public function test_deleting_and_term_counts(): void
    {
        $this->note()->assertRedirect();
        $this->note(['kind' => 'concern', 'category' => 'disruption', 'note' => 'Talked during the test.'])->assertRedirect();
        $note = BehaviourNote::withoutGlobalScopes()->first();

        // Only the author (for 7 days) or behaviour.manage may delete.
        $this->actingInSchool($this->homeroom, $this->school)->delete("/students/{$this->student->id}/behaviour/{$note->id}")->assertForbidden();
        $this->travelTo('2026-12-18 09:00:00');
        $this->actingInSchool($this->teacher, $this->school)->delete("/students/{$this->student->id}/behaviour/{$note->id}")->assertForbidden();
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->actingInSchool($director, $this->school)->delete("/students/{$this->student->id}/behaviour/{$note->id}")->assertRedirect();
        $this->assertSame(1, BehaviourNote::withoutGlobalScopes()->count());

        $counts = app(CurrentSchool::class)->run($this->school, fn () => app(Behaviour::class)
            ->counts([$this->student->id], Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')));
        $this->assertSame(['praise' => 0, 'concern' => 1], $counts[$this->student->id]);
    }
}
