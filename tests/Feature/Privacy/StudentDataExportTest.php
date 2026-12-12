<?php

namespace Tests\Feature\Privacy;

use App\Domains\Access\SystemRoles;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class StudentDataExportTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    public function test_admin_downloads_a_students_data_and_it_is_audited(): void
    {
        $assignment = DB::table('assignments')->insertGetId([
            'school_id' => $this->school->id, 'class_offering_id' => $this->offering->id, 'title' => 'Essay on rivers',
            'max_score' => 10, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $submission = DB::table('assignment_submissions')->insertGetId([
            'school_id' => $this->school->id, 'assignment_id' => $assignment, 'student_id' => $this->student->id,
            'attempt_number' => 1, 'text_response' => 'The Abay is long.', 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('submission_files')->insert([
            'school_id' => $this->school->id, 'submission_id' => $submission, 'storage_key' => 'secret/path.pdf',
            'original_filename' => 'rivers.pdf', 'mime_type' => 'application/pdf', 'file_size' => 10, 'created_at' => now(), 'updated_at' => now(),
        ]);
        // The classmate's work must not appear.
        DB::table('assignment_submissions')->insert([
            'school_id' => $this->school->id, 'assignment_id' => $assignment, 'student_id' => $this->classmate->id,
            'attempt_number' => 1, 'text_response' => 'Classmate answer', 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingInSchool($this->admin, $this->school)
            ->post(route('school.students.export', $this->student))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));

        $data = json_decode($response->getContent(), true);
        $this->assertSame($this->student->admission_number, $data['student']['admission_number']);
        $this->assertSame($this->studentUser->email, $data['account']['email']);
        $this->assertCount(1, $data['enrollments']);
        $this->assertCount(1, $data['assignment_submissions']);
        $this->assertSame('The Abay is long.', $data['assignment_submissions'][0]['text_response']);
        $this->assertSame('rivers.pdf', $data['assignment_submissions'][0]['files'][0]['original_filename']);

        $body = $response->getContent();
        $this->assertStringNotContainsString('Classmate answer', $body);
        $this->assertStringNotContainsString('secret/path.pdf', $body);
        $this->assertStringNotContainsString('password', $body);
        $this->assertStringNotContainsString('two_factor', $body);

        $this->assertTrue(AuditLog::query()->where('action', 'exported')
            ->where('entity_id', $this->student->id)->where('actor_user_id', $this->admin->id)->exists());
    }

    public function test_only_staff_who_manage_students_can_export(): void
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post(route('school.students.export', $this->student))
            ->assertForbidden();

        $other = School::factory()->create();
        $otherAdmin = $this->memberOf($other, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($otherAdmin, $other)
            ->post(route('school.students.export', $this->student))
            ->assertNotFound();
    }
}
