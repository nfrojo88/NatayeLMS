<?php

namespace Tests\Feature\Academy;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Models\AcademyCertificate;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $student;

    private User $parent;

    private StudentGuardian $link;

    private AcademyCourse $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->student = User::factory()->create(['name' => 'Abel Girma Tesfaye']);
        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $student = $this->enrolledStudent($this->school, $this->section($this->school, $this->currentYear($this->school)), $this->student);
        $this->link = app(CurrentSchool::class)->run($this->school, function () use ($student) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now()]);

            return $link;
        });

        $this->course = AcademyCourse::create(['title' => 'Grade 8 Science revision', 'exam_level' => ExamLevel::Grade8, 'subject' => 'Science', 'is_free' => true, 'is_published' => true]);
        $this->course->lessons()->createMany([['title' => 'Matter', 'sequence' => 1], ['title' => 'Energy', 'sequence' => 2]]);
    }

    private function finishCourse(): AcademyCertificate
    {
        [$first, $second] = $this->course->lessons()->get()->all();
        $this->actingInSchool($this->student, $this->school)->post("/academy/lessons/{$first->id}/done");
        $this->assertSame(0, AcademyCertificate::count(), 'Not until every lesson is done');
        $this->actingInSchool($this->student, $this->school)->post("/academy/lessons/{$second->id}/done")
            ->assertRedirect("/academy/courses/{$this->course->id}")->assertSessionHas('status', 'You have finished this course. Your certificate is ready.');

        return AcademyCertificate::sole();
    }

    public function test_finishing_a_course_issues_one_certificate(): void
    {
        $this->actingInSchool($this->student, $this->school)->get("/academy/courses/{$this->course->id}")->assertSee('Finish every lesson to earn a certificate.');
        $certificate = $this->finishCourse();

        $this->assertMatchesRegularExpression('/^NC-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $certificate->code);
        $this->assertSame(['Abel Girma Tesfaye', 'Grade 8 Science revision', 2], [$certificate->student_name, $certificate->course_title, $certificate->lessons]);
        $this->assertSame('Certificate earned', $this->student->notifications()->sole()->data['title']);

        // Doing a lesson again changes nothing.
        $this->actingInSchool($this->student, $this->school)->post("/academy/lessons/{$this->course->lessons()->first()->id}/done");
        $this->assertSame(1, AcademyCertificate::count());

        $this->actingInSchool($this->student, $this->school)->get("/academy/courses/{$this->course->id}")->assertSee('My certificate');
        $this->actingInSchool($this->student, $this->school)->get('/academy/certificates')->assertOk()->assertSee($certificate->code);
        $this->actingInSchool($this->student, $this->school)->get("/academy/certificates/{$certificate->id}")->assertOk()
            ->assertSee('Certificate of completion')->assertSee('Abel Girma Tesfaye')->assertSee('Grade 8 regional exam')->assertSee($certificate->code);

        // The name is kept as it was on the day.
        $this->student->update(['name' => 'Someone Else']);
        $this->actingInSchool($this->student, $this->school)->get("/academy/certificates/{$certificate->id}")->assertSee('Abel Girma Tesfaye');
    }

    public function test_only_the_student_and_their_parents_open_it(): void
    {
        $certificate = $this->finishCourse();

        $this->actingInSchool($this->parent, $this->school)->get('/academy/certificates')->assertOk()->assertSee('Grade 8 Science revision');
        $this->actingInSchool($this->parent, $this->school)->get("/academy/certificates/{$certificate->id}")->assertOk();

        $classmate = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->actingInSchool($classmate, $this->school)->get("/academy/certificates/{$certificate->id}")->assertNotFound();
        $this->actingInSchool($classmate, $this->school)->get('/academy/certificates')->assertSee('No certificates yet');

        $this->link->update(['can_view_academic' => false]);
        $this->actingInSchool($this->parent, $this->school)->get("/academy/certificates/{$certificate->id}")->assertNotFound();
    }

    public function test_anyone_can_check_a_code(): void
    {
        $certificate = $this->finishCourse();
        auth()->logout();

        $loose = strtolower(str_replace('-', ' ', $certificate->code));
        $this->get('/certificate-check?code='.urlencode($loose))->assertOk()
            ->assertSee('This certificate is real.')->assertSee('Abel T.')->assertDontSee('Girma')->assertSee('Grade 8 Science revision');
        $this->get('/certificate-check?code=NC-0000-0000')->assertOk()->assertSee('No certificate has this code.');
        $this->get('/certificate-check')->assertOk()->assertDontSee('No certificate has this code.');
    }

    public function test_certificates_over_the_api(): void
    {
        [$first, $second] = $this->course->lessons()->get()->all();
        $token = $this->student->createToken('phone')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/academy/lessons/{$first->id}/complete")->assertOk()->assertJsonPath('data.certificate', null);
        $code = $this->withToken($token)->postJson("/api/v1/academy/lessons/{$second->id}/complete")->assertOk()
            ->assertJsonPath('data.certificate.course_title', 'Grade 8 Science revision')->json('data.certificate.code');
        $this->withToken($token)->getJson('/api/v1/academy/certificates')->assertOk()
            ->assertJsonPath('data.0.code', $code)->assertJsonPath('data.0.check_url', url('/certificate-check?code='.$code));
    }
}
