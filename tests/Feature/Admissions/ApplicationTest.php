<?php

namespace Tests\Feature\Admissions;

use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Admissions\ApplicationStatus;
use App\Domains\Admissions\Models\AdmissionApplication;
use App\Domains\Admissions\Notifications\ApplicationUpdate;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private Section $section;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow('2026-12-20 09:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->section = $this->section($this->school, $this->currentYear($this->school), 3);
    }

    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    private function office()
    {
        return $this->actingInSchool($this->registrar, $this->school);
    }

    private function openApplications(): void
    {
        $this->office()->put('/applications/settings', ['applications_open' => 1, 'applications_intro' => 'Places in Grade 3.'])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    private function form(array $data = []): array
    {
        return $data + [
            'grade_id' => $this->section->grade_id,
            'child_first_name' => 'Liya',
            'child_middle_name' => 'Bekele',
            'child_last_name' => 'Alemu',
            'date_of_birth' => '2018-03-14',
            'gender' => 'Female',
            'guardian_name' => 'Bekele Alemu',
            'relationship' => 'Father',
            'phone' => '+251 911 22 33 44',
            'email' => 'bekele@example.com',
        ];
    }

    private function apply(array $data = [])
    {
        return $this->post("/apply/{$this->school->slug}", $this->form($data));
    }

    public function test_a_family_applies_and_checks_the_application(): void
    {
        Notification::fake();
        $this->get("/apply/{$this->school->slug}")->assertOk()->assertSeeText('not taking applications online');
        $this->apply()->assertNotFound();

        $this->openApplications();
        $this->get("/apply/{$this->school->slug}")->assertOk()->assertSeeText('Places in Grade 3.');
        $this->apply(['website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->apply(['phone' => 'call me'])->assertSessionHasErrors('phone');
        $this->apply(['date_of_birth' => '2030-01-01'])->assertSessionHasErrors('date_of_birth');

        $response = $this->apply()->assertRedirect("/apply/{$this->school->slug}/status");
        $application = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        $this->assertMatchesRegularExpression('/^A[A-Z2-9]{6}$/', $application->reference);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $response->assertSessionHas('submitted', $application->reference);

        Notification::assertSentTo($this->registrar, SchoolNotification::class, fn ($n) => $n->title === 'New application' && str_contains($n->body, 'Liya Bekele Alemu'));
        Notification::assertSentTo(new AnonymousNotifiable, ApplicationUpdate::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'bekele@example.com' && $n->subject === 'Application received');

        // The family checks with the reference and the phone written another way.
        $this->post("/apply/{$this->school->slug}/status", ['reference' => strtolower($application->reference), 'phone' => '0911223344'])
            ->assertOk()->assertSeeText('Liya Bekele Alemu')->assertSeeText('New');
        $this->post("/apply/{$this->school->slug}/status", ['reference' => $application->reference, 'phone' => '0911000000'])
            ->assertOk()->assertSeeText('No application matches');

        // Another school's page does not find it.
        $other = School::factory()->create();
        $this->post("/apply/{$other->slug}/status", ['reference' => $application->reference, 'phone' => '0911223344'])->assertSeeText('No application matches');
    }

    public function test_one_phone_cannot_flood_the_school(): void
    {
        $this->openApplications();
        for ($i = 0; $i < 5; $i++) {
            app(CurrentSchool::class)->run($this->school, fn () => AdmissionApplication::create($this->form(['reference' => "AXXXXX{$i}", 'child_first_name' => "Child{$i}"])));
        }
        $this->apply()->assertSessionHasErrors('phone');
    }

    public function test_interview_decision_and_admission(): void
    {
        $this->openApplications();
        $this->apply();
        $application = AdmissionApplication::withoutGlobalScopes()->firstOrFail();
        Notification::fake();

        $this->office()->get('/applications')->assertOk()->assertSeeText('Liya Bekele Alemu');
        $this->office()->get("/applications/{$application->id}")->assertOk()->assertSeeText('Book an interview')->assertDontSeeText('Admit as a student');

        $this->office()->post("/applications/{$application->id}/interview", ['interview_at' => '2026-12-19T10:00'])->assertSessionHasErrors('interview_at');
        $this->office()->post("/applications/{$application->id}/interview", ['interview_at' => '2026-12-23T10:30', 'interview_note' => 'Bring the birth certificate.'])
            ->assertSessionHas('status', 'Interview booked. The family was emailed.');
        $application->refresh();
        $this->assertSame(ApplicationStatus::Interview, $application->status);
        $this->assertSame('2026-12-23 07:30:00', $application->interview_at->utc()->format('Y-m-d H:i:s'));
        Notification::assertSentTo(new AnonymousNotifiable, ApplicationUpdate::class, fn ($n) => $n->subject === 'Interview booked' && str_contains($n->lines[0], '10:30'));

        // Admission waits for a place to be offered.
        $this->office()->post("/applications/{$application->id}/admit", ['admission_number' => '2027-050'])->assertSessionHasErrors('admission_number');
        $this->office()->post("/applications/{$application->id}/decide", ['status' => 'accepted', 'decision_note' => 'Welcome!'])->assertSessionHasNoErrors();
        $this->assertSame(ApplicationStatus::Accepted, $application->fresh()->status);

        $this->post("/apply/{$this->school->slug}/status", ['reference' => $application->reference, 'phone' => '0911223344'])
            ->assertSeeText('Offered a place')->assertSeeText('Welcome!');

        $this->office()->post("/applications/{$application->id}/admit", ['admission_number' => '2027-050', 'section_id' => $this->section->id])
            ->assertRedirect();
        $student = Student::withoutGlobalScopes()->where('admission_number', '2027-050')->firstOrFail();
        $this->assertSame(['Liya', 'Bekele', 'Alemu', '2018-03-14'], [$student->first_name, $student->middle_name, $student->last_name, $student->date_of_birth->toDateString()]);
        $link = StudentGuardian::withoutGlobalScopes()->where('student_id', $student->id)->with('guardian')->firstOrFail();
        $this->assertSame('Bekele Alemu', $link->guardian->full_name);
        $this->assertNull($link->verified_at);
        $application->refresh();
        $this->assertSame(ApplicationStatus::Admitted, $application->status);
        $this->assertSame($student->id, $application->student_id);

        // A closed application takes no more decisions.
        $this->office()->post("/applications/{$application->id}/decide", ['status' => 'declined'])->assertSessionHasErrors('status');
    }

    public function test_only_office_staff_see_applications(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->get('/applications')->assertForbidden();

        $other = School::factory()->create();
        $grade = $this->section($other, $this->currentYear($other))->grade_id;
        $otherApp = app(CurrentSchool::class)->run($other, fn () => AdmissionApplication::create($this->form(['reference' => 'AOTHER1', 'grade_id' => $grade])));
        $this->office()->get("/applications/{$otherApp->id}")->assertNotFound();
    }
}
