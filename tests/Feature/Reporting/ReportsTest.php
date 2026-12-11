<?php

namespace Tests\Feature\Reporting;

use App\Domains\Access\SystemRoles;
use App\Domains\Assignments\Actions\SaveAssignment;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Reporting\Reports;
use App\Domains\Reporting\ReportTable;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();

        app(CurrentSchool::class)->run($this->school, function () {
            $attendance = app(RecordAttendance::class);
            $attendance->handle($this->offering, Carbon::parse('2026-12-08'), [$this->student->id => ['status' => 'present'], $this->classmate->id => ['status' => 'absent']], true);
            $attendance->handle($this->offering, Carbon::parse('2026-12-09'), [$this->student->id => ['status' => 'late'], $this->classmate->id => ['status' => 'absent']], true);
            // Drafts are not counted.
            $attendance->handle($this->offering, Carbon::parse('2026-12-10'), [$this->student->id => ['status' => 'absent'], $this->classmate->id => ['status' => 'absent']], false);

            $assignment = app(SaveAssignment::class)->handle($this->offering, [
                'title' => 'Essay', 'max_score' => 10, 'submission_type' => 'text', 'allow_late' => true, 'max_attempts' => 1,
                'due_at' => Carbon::parse('2026-12-09 12:00'),
            ]);
            $assignment->update(['status' => AssignmentStatus::Published]);
            $assignment->submissions()->create(['student_id' => $this->student->id, 'attempt_number' => 1, 'text_response' => 'x', 'submitted_at' => now(), 'is_late' => false, 'status' => 'submitted']);
        });
    }

    private function report(string $key, array $query = [])
    {
        return $this->actingInSchool($this->admin, $this->school)->get(route('school.reports.show', [$key, ...$query]));
    }

    public function test_every_report_opens_for_the_school_admin(): void
    {
        $this->actingInSchool($this->admin, $this->school)->get('/reports')->assertOk()->assertSee('Audit log');

        foreach (array_keys(Reports::DEFINITIONS) as $key) {
            $this->report($key, ['student_id' => $this->student->id])->assertOk();
        }
    }

    public function test_attendance_counts_submitted_registers_only(): void
    {
        $this->report('attendance', ['from' => '2026-12-01', 'to' => '2026-12-10'])
            ->assertOk()->assertSeeInOrder(['Mathematics', '2', '1', '1', '2', '0', '50%']);

        $this->report('absence', ['from' => '2026-12-01', 'to' => '2026-12-10'])
            ->assertSee($this->classmate->fullName())->assertDontSee($this->student->fullName());
    }

    public function test_assignment_completion_counts_missing_work(): void
    {
        $this->report('assignments', ['from' => '2026-12-01', 'to' => '2026-12-31'])
            ->assertOk()->assertSeeInOrder(['Mathematics', '1', '2', '1', '0', '1', '0', '50%']);
    }

    public function test_csv_and_pdf_exports(): void
    {
        $csv = $this->report('enrollment', ['format' => 'csv']);
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Section,Capacity,"Active students"', $content);
        $this->assertStringContainsString('Total,,2,', $content);

        $pdf = $this->report('attendance', ['format' => 'pdf']);
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_csv_cells_cannot_run_as_formulas(): void
    {
        $table = new ReportTable('T', '', ['A'], [['=HYPERLINK("x")'], ['-12'], ['@cmd']]);

        $this->assertSame([['A'], ["'=HYPERLINK(\"x\")"], ['-12'], ["'@cmd"]], $table->csvRows());
    }

    public function test_reports_need_permission(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/reports')->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get('/reports/attendance')->assertForbidden();

        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get('/reports/enrollment')->assertOk();
        $this->actingInSchool($registrar, $this->school)->get('/reports/audit')->assertForbidden();
        $this->actingInSchool($registrar, $this->school)->get('/reports')->assertOk()->assertDontSee('Audit log');

        $this->report('nonsense')->assertNotFound();
    }

    public function test_reports_stay_inside_the_school(): void
    {
        $other = School::factory()->create();
        AuditLog::create(['school_id' => $other->id, 'action' => 'secret.other_school', 'entity_type' => 'x']);
        AuditLog::create(['school_id' => $this->school->id, 'action' => 'visible.own_school', 'entity_type' => 'x']);

        $this->report('audit')->assertOk()->assertSee('visible.own_school')->assertDontSee('secret.other_school');

        // A student of another school cannot be reported on.
        $year = $this->currentYear($other);
        $outsider = $this->enrolledStudent($other, $this->section($other, $year));
        $this->report('student', ['student_id' => $outsider->id])->assertOk()->assertDontSee($outsider->fullName());
    }
}
