<?php

namespace Tests\Feature\ParentPortal;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\GenerateReportCards;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\School\Assessment\ReportCardController;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use BuildsAssessmentClass;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
    }

    private function link(Student $student, bool $verified = true, bool $academic = true): StudentGuardian
    {
        return app(CurrentSchool::class)->run($this->school, function () use ($student, $verified, $academic) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Parent', 'relationship' => 'Mother', 'phone' => '+251911000001']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => $verified ? now() : null, 'can_view_academic' => $academic]);

            return $link;
        });
    }

    private function publishResults(): void
    {
        $this->inSchool($this->school)->run($this->school, function () {
            app(CurrentSchool::class)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $exam = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Exam', 'term_id' => $this->term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
            ]);
            app(RecordMarks::class)->handle($exam, [$this->student->id => ['score' => 77], $this->classmate->id => ['score' => 60]]);
            $exam->update(['status' => AssessmentStatus::Graded]);
            app(CalculateResults::class)->handle($this->offering, $this->term);
            app(ResultWorkflow::class)->approve($this->offering, $this->term);
            app(ResultWorkflow::class)->publish($this->offering, $this->term);
        });
    }

    public function test_parent_sees_only_verified_children(): void
    {
        $this->link($this->student);
        $this->link($this->classmate, verified: false);

        $this->actingInSchool($this->parent, $this->school)->get('/family')->assertRedirect("/family/{$this->student->id}");
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertOk()->assertSee($this->student->fullName())->assertDontSee($this->classmate->fullName());
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->classmate->id}")->assertNotFound();

        $this->actingInSchool($this->teacher, $this->school)->get('/family')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get("/family/{$this->student->id}")->assertNotFound();
    }

    public function test_child_switcher_with_two_children(): void
    {
        $this->link($this->student);
        $this->link($this->classmate);

        $this->actingInSchool($this->parent, $this->school)->get('/family')->assertOk()
            ->assertSee($this->student->fullName())->assertSee($this->classmate->fullName());
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->classmate->id}")
            ->assertOk()->assertSee($this->student->first_name)->assertSee($this->classmate->first_name);
    }

    public function test_results_and_report_cards_follow_the_academic_permission(): void
    {
        $this->link($this->student);
        $this->publishResults();

        // The guardian is told, with a link to the parent portal.
        $note = DatabaseNotification::where('notifiable_id', $this->parent->id)->latest()->firstOrFail();
        $this->assertStringStartsWith($this->student->first_name.': Results published', $note->data['title']);
        $this->assertStringEndsWith("/family/{$this->student->id}", $note->data['url']);

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertOk()->assertSee('77.0 %');

        $this->inSchool($this->school)->run($this->school, function () {
            app(CurrentSchool::class)->set($this->school, $this->membershipOf($this->admin, $this->school));
            app(GenerateReportCards::class)->handle($this->term, $this->section);
            app(GenerateReportCards::class)->publish($this->term, $this->section);
        });
        $this->inSchool($this->school);
        $url = ReportCardController::url(ReportCard::where('student_id', $this->student->id)->firstOrFail());
        $this->actingInSchool($this->parent, $this->school)->get($url)->assertOk();

        // Without academic access: no grades, no report card.
        StudentGuardian::query()->update(['can_view_academic' => false]);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertOk()->assertDontSee('77.0 %')->assertSee('has not shared grades');
        $this->actingInSchool($this->parent, $this->school)->get($url)->assertForbidden();
    }

    public function test_no_grade_notifications_without_academic_access(): void
    {
        $this->link($this->student, academic: false);
        $this->publishResults();

        $this->assertSame(0, DatabaseNotification::where('notifiable_id', $this->parent->id)->count());
    }

    public function test_guardians_are_told_about_absences(): void
    {
        $this->link($this->student);

        app(CurrentSchool::class)->run($this->school, fn () => app(RecordAttendance::class)->handle(
            $this->offering,
            Carbon::parse('2026-12-10'),
            [$this->student->id => ['status' => 'absent'], $this->classmate->id => ['status' => 'present']],
            true,
        ));

        $note = DatabaseNotification::where('notifiable_id', $this->parent->id)->firstOrFail();
        $this->assertSame(SchoolNotification::KIND_ATTENDANCE, $note->data['kind']);
        $this->assertStringContainsString('Absent from Mathematics', $note->data['title']);
        $this->assertSame(1, DatabaseNotification::count());

        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")
            ->assertSee('0%')->assertSee('Absent: 1');
    }

    public function test_email_can_be_turned_off_per_kind(): void
    {
        $this->parent->forceFill(['password' => 'secret-password'])->save();
        $notification = new SchoolNotification($this->school->id, $this->school->name, SchoolNotification::KIND_RESULT, 'T', 'B', url('/'));

        $this->actingInSchool($this->parent, $this->school)->put('/notifications/settings', [
            'email' => ['announcement' => '1', 'result' => '0'],
        ])->assertSessionHasNoErrors();

        $membership = $this->membershipOf($this->parent, $this->school)->refresh();
        $this->assertFalse($membership->wantsEmail('result'));
        $this->assertTrue($membership->wantsEmail('announcement'));
        $this->assertNotContains('mail', $notification->via($this->parent->refresh()));
        $announcement = new SchoolNotification($this->school->id, $this->school->name, SchoolNotification::KIND_ANNOUNCEMENT, 'T', 'B', url('/'));
        $this->assertContains('mail', $announcement->via($this->parent));

        $this->actingInSchool($this->parent, $this->school)->get('/notifications/settings')->assertOk()->assertSee('Absences');
    }
}
