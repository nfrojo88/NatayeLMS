<?php

namespace Tests\Feature;

use App\Domains\Access\SystemRoles;
use App\Domains\Imports\Models\Import;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        $this->school = School::factory()->create();
        $this->admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
    }

    private function upload(string $type, string $csv, ?User $as = null)
    {
        return $this->actingInSchool($as ?? $this->admin, $this->school)->post('/imports', [
            'import_type' => $type,
            'file' => UploadedFile::fake()->createWithContent('rows.csv', $csv),
        ]);
    }

    public function test_student_import_adds_good_rows_and_reports_bad_ones(): void
    {
        $year = $this->currentYear($this->school);
        $this->section($this->school, $year, 1, 'A');

        $csv = "\xEF\xBB\xBFadmission_number,first_name,last_name,date_of_birth,grade,section,guardian_name,guardian_phone\n"
            ."S-1,Abel,Tesfaye,2019-01-02,Grade 1,A,Meron,+251911000001\n"
            ."S-2,Hana,Girma,,,,,\n"
            ."S-1,Duplicate,Number,,,,,\n"
            .",Missing,Admission,,,,,\n"
            ."S-3,Bad,Class,,Grade 1,Z,,\n";

        $response = $this->upload('students', $csv);

        $this->inSchool($this->school);
        $import = Import::firstOrFail();
        $response->assertRedirect(route('school.imports.show', $import));

        $this->assertSame('completed', $import->status);
        $this->assertSame(2, $import->summary_json['created']);
        $this->assertSame(3, $import->summary_json['failed']);
        $this->assertSame([4, 5, 6], array_column($import->summary_json['errors'], 'row'));

        $this->assertSame(['S-1', 'S-2'], Student::orderBy('admission_number')->pluck('admission_number')->all());
        $abel = Student::where('admission_number', 'S-1')->first();
        $this->assertSame(StudentStatus::Active, $abel->status);
        $this->assertSame(1, $abel->guardianLinks()->count());
        $this->assertSame(StudentStatus::Applicant, Student::where('admission_number', 'S-2')->first()->status);

        Storage::disk('local')->assertMissing($import->file_path);
        $this->actingInSchool($this->admin, $this->school)->get(route('school.imports.show', $import))->assertOk()->assertSee('2 added');
    }

    public function test_missing_columns_are_reported(): void
    {
        $this->upload('students', "first_name,last_name\nA,B\n");

        $this->inSchool($this->school);
        $import = Import::firstOrFail();
        $this->assertStringContainsString('admission_number', $import->summary_json['errors'][0]['messages'][0]);
        $this->assertSame(0, Student::count());
    }

    public function test_staff_import_invites_people(): void
    {
        $this->upload('staff', "name,email,roles\nAbebe,abebe@example.com,teacher\nBad,bad@example.com,parent\n");

        $this->inSchool($this->school);
        $import = Import::firstOrFail();
        $this->assertSame(1, $import->summary_json['created']);
        $this->assertSame(1, $import->summary_json['failed']);
        $this->assertTrue($this->membershipOf(User::where('email', 'abebe@example.com')->firstOrFail(), $this->school)->hasRole(SystemRoles::TEACHER));
    }

    public function test_imports_are_limited_by_permission_and_school(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);

        $this->actingInSchool($teacher, $this->school)->get('/imports')->assertForbidden();
        $this->upload('students', "admission_number,first_name,last_name\n", $teacher)->assertForbidden();
        $this->upload('staff', "name,email,roles\n", $registrar)->assertForbidden();
        $this->actingInSchool($registrar, $this->school)->get('/imports/templates/students')->assertOk();

        $other = School::factory()->create();
        $this->inSchool($other);
        $foreign = Import::create(['import_type' => 'students', 'file_path' => 'x.csv', 'status' => 'completed']);
        $this->actingInSchool($this->admin, $this->school)->get("/imports/{$foreign->id}")->assertNotFound();
    }
}
