<?php

namespace Tests\Feature\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Access\SystemRoles;
use App\Domains\Attendance\Enums\AbsenceNoteStatus;
use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Attendance\Models\AttendanceChangeLog;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AbsenceNoteTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private User $admin;

    private User $parent;

    private ClassOffering $offering;

    /** @var list<Student> */
    private array $students;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2026-12-10 10:00:00');

        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $this->offering = $this->offering($this->school, $section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
        $this->students = [$this->enrolledStudent($this->school, $section), $this->enrolledStudent($this->school, $section)];

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->students[0], ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function mark(string $first, string $date = '2026-12-10')
    {
        return $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->offering->id}/attendance", [
            'attendance_date' => $date,
            'marks' => [$this->students[0]->id => ['status' => $first], $this->students[1]->id => ['status' => 'present']],
            'action' => 'submit',
        ])->assertSessionHasNoErrors();
    }

    private function report(array $data = [])
    {
        return $this->actingInSchool($this->parent, $this->school)
            ->post("/family/{$this->students[0]->id}/absences", $data + ['starts_on' => '2026-12-09', 'ends_on' => '2026-12-11', 'reason' => 'illness', 'details' => 'Fever']);
    }

    private function note(): AbsenceNote
    {
        $this->inSchool($this->school);

        return AbsenceNote::latest('id')->firstOrFail();
    }

    public function test_accepting_a_note_excuses_recorded_absences_and_tells_the_family(): void
    {
        $this->mark('absent');

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->students[0]->id}")->assertOk()->assertSee('Report an absence');
        $this->report()->assertSessionHasNoErrors()->assertRedirect("/family/{$this->students[0]->id}/absences");
        $note = $this->note();
        $this->assertSame(AbsenceNoteStatus::Pending, $note->status);
        $this->assertNotNull($note->guardian_id);

        $this->actingInSchool($this->admin, $this->school)->get('/absence-notes')->assertOk()->assertSee($this->students[0]->fullName())->assertSee('Fever');
        $this->actingInSchool($this->admin, $this->school)->get('/dashboard')->assertSee('1 absence note waiting for an answer');

        $this->actingInSchool($this->admin, $this->school)
            ->post("/absence-notes/{$note->id}/review", ['decision' => 'accept'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Note accepted; 1 absence was excused.');

        $this->inSchool($this->school);
        $record = AttendanceRecord::where('student_id', $this->students[0]->id)->sole();
        $this->assertSame(AttendanceStatus::Excused, $record->status);
        $this->assertSame(1, AttendanceChangeLog::where('attendance_record_id', $record->id)->count());
        $this->assertSame(AbsenceNoteStatus::Approved, $note->fresh()->status);
        $this->assertSame($this->admin->id, $note->fresh()->reviewed_by_user_id);
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => str_contains($n->toArray($this->parent)['title'] ?? '', 'Absence note accepted'));

        // A second answer is refused.
        $this->actingInSchool($this->admin, $this->school)
            ->post("/absence-notes/{$note->id}/review", ['decision' => 'decline', 'review_note' => 'x'])
            ->assertSessionHasErrors('note');
    }

    public function test_a_register_taken_after_acceptance_marks_the_student_excused(): void
    {
        $this->report()->assertSessionHasNoErrors();
        $note = $this->note();

        // Waiting notes are shown to the teacher but change nothing.
        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}/attendance")
            ->assertOk()->assertSee('Absence reported: Illness');

        $this->actingInSchool($this->admin, $this->school)->post("/absence-notes/{$note->id}/review", ['decision' => 'accept'])
            ->assertSessionHas('status', 'Note accepted.');

        $this->actingInSchool($this->teacher, $this->school)->get("/classes/{$this->offering->id}/attendance")
            ->assertOk()->assertSee('Absence note: Illness')->assertSee('data-keep-status', false);

        Notification::fake();
        $this->mark('absent');

        $this->inSchool($this->school);
        $record = AttendanceRecord::where('student_id', $this->students[0]->id)->sole();
        $this->assertSame(AttendanceStatus::Excused, $record->status);
        $this->assertSame('Absence note: Illness', $record->remarks);
        Notification::assertNothingSentTo($this->parent);
    }

    public function test_declining_needs_a_reply_and_excuses_nothing(): void
    {
        $this->mark('absent');
        $this->report()->assertSessionHasNoErrors();
        $note = $this->note();

        $this->actingInSchool($this->admin, $this->school)->post("/absence-notes/{$note->id}/review", ['decision' => 'decline'])
            ->assertSessionHasErrors('review_note');
        $this->actingInSchool($this->admin, $this->school)->post("/absence-notes/{$note->id}/review", ['decision' => 'decline', 'review_note' => 'Please bring a doctor\'s letter.'])
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame(AbsenceNoteStatus::Declined, $note->fresh()->status);
        $this->assertSame(AttendanceStatus::Absent, AttendanceRecord::where('student_id', $this->students[0]->id)->sole()->status);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->students[0]->id}/absences")
            ->assertOk()->assertSee('Not accepted')->assertSee('Please bring a doctor&#039;s letter.', false);
    }

    public function test_dates_are_checked_and_waiting_notes_can_be_withdrawn(): void
    {
        $this->report(['starts_on' => '2026-10-01', 'ends_on' => '2026-10-02'])->assertSessionHasErrors('starts_on');
        $this->report(['starts_on' => '2026-12-10', 'ends_on' => '2027-01-20'])->assertSessionHasErrors('ends_on');
        $this->report(['starts_on' => '2026-12-10', 'ends_on' => '2026-12-09'])->assertSessionHasErrors('ends_on');
        $this->report(['starts_on' => '2027-04-01', 'ends_on' => null])->assertSessionHasErrors('ends_on');

        $this->report()->assertSessionHasNoErrors();
        $this->report(['starts_on' => '2026-12-11', 'ends_on' => null])->assertSessionHasErrors('starts_on');
        $note = $this->note();

        $this->actingInSchool($this->parent, $this->school)->post("/family/{$this->students[0]->id}/absences/{$note->id}/withdraw")
            ->assertSessionHasNoErrors();
        $this->assertSame(AbsenceNoteStatus::Withdrawn, $note->fresh()->status);

        // The days are free again.
        $this->report(['starts_on' => '2026-12-11', 'ends_on' => null])->assertSessionHasNoErrors();
    }

    public function test_school_records_a_phone_note_that_is_accepted_at_once(): void
    {
        $this->mark('absent');

        $this->actingInSchool($this->admin, $this->school)->post('/absence-notes', [
            'student_id' => $this->students[0]->id, 'starts_on' => '2026-12-10', 'reason' => 'family',
        ])->assertSessionHasNoErrors();

        $note = $this->note();
        $this->assertSame(AbsenceNoteStatus::Approved, $note->status);
        $this->assertNull($note->guardian_id);
        $this->assertSame('2026-12-10', $note->ends_on->toDateString());
        $this->assertSame(AttendanceStatus::Excused, AttendanceRecord::where('student_id', $this->students[0]->id)->sole()->status);
    }

    public function test_access_is_limited_to_verified_guardians_and_approvers(): void
    {
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->students[1]->id}/absences")->assertNotFound();
        $this->actingInSchool($this->parent, $this->school)
            ->post("/family/{$this->students[1]->id}/absences", ['starts_on' => '2026-12-10', 'reason' => 'illness'])->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->get('/absence-notes')->assertForbidden();
        $this->actingInSchool($this->parent, $this->school)->get('/absence-notes')->assertForbidden();

        $this->report()->assertSessionHasNoErrors();
        $note = $this->note();

        $other = School::factory()->create();
        $otherAdmin = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($otherAdmin, $other)->post("/absence-notes/{$note->id}/review", ['decision' => 'accept'])->assertNotFound();
        $this->actingInSchool($otherAdmin, $other)->post('/absence-notes', [
            'student_id' => $this->students[0]->id, 'starts_on' => '2026-12-10', 'reason' => 'family',
        ])->assertSessionHasErrors('student_id');
        $this->assertTrue($note->fresh()->isPending());
    }

    public function test_the_mobile_api_lists_and_reports_absences(): void
    {
        $token = $this->parent->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/children/{$this->students[0]->id}/absences", ['starts_on' => '2026-12-11', 'reason' => 'medical'])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.ends_on', '2026-12-11');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/children/{$this->students[0]->id}/absences")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reason', 'medical');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/v1/children/{$this->students[1]->id}/absences")->assertNotFound();
    }
}
