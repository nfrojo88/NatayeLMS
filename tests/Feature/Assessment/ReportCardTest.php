<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Enums\ReportCardStatus;
use App\Domains\Grading\Models\ReportCard;
use App\Http\Controllers\School\Assessment\ReportCardController;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ReportCardTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
    }

    private function publishedResults(): void
    {
        $this->inSchool($this->school)->run($this->school, function () {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $assessment = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Exam', 'term_id' => $this->term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
            ]);
            app(RecordMarks::class)->handle($assessment, [$this->student->id => ['score' => 91], $this->classmate->id => ['score' => 55]]);
            $assessment->update(['status' => AssessmentStatus::Graded]);
            app(CalculateResults::class)->handle($this->offering, $this->term);
            app(ResultWorkflow::class)->approve($this->offering, $this->term);
            app(ResultWorkflow::class)->publish($this->offering, $this->term);
        });
    }

    private function generate(): void
    {
        $this->actingInSchool($this->admin, $this->school)->post('/report-cards/generate', [
            'term_id' => $this->term->id, 'section_id' => $this->section->id,
        ])->assertSessionHasNoErrors();
    }

    public function test_report_cards_are_generated_published_and_downloaded(): void
    {
        $this->publishedResults();
        $this->generate();

        $this->inSchool($this->school);
        $card = ReportCard::where('student_id', $this->student->id)->firstOrFail();
        $this->assertSame(ReportCardStatus::Ready, $card->status);
        $this->assertEquals(91.0, $card->summary_json['average']);
        $this->assertSame('A', $card->summary_json['average_grade']);
        Storage::disk('local')->assertExists($card->storage_key);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($card->storage_key));

        $url = ReportCardController::url($card);
        // Not published yet: the student cannot download it.
        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertForbidden();
        $this->actingInSchool($this->admin, $this->school)->get($url)->assertOk();

        $this->actingInSchool($this->admin, $this->school)->post('/report-cards/publish', [
            'term_id' => $this->term->id, 'section_id' => $this->section->id,
        ])->assertSessionHasNoErrors();

        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/results')->assertSee('Semester 1 report card');
        $this->actingInSchool($this->studentUser, $this->school)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingInSchool(User::findOrFail($this->classmate->user_id), $this->school)->get($url)->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get('/report-cards')->assertForbidden();

        // Regenerating keeps published cards.
        $this->generate();
        $this->assertSame(ReportCardStatus::Published, $card->fresh()->status);
    }

    public function test_cards_without_published_results_fail_with_a_reason(): void
    {
        $this->generate();

        $this->inSchool($this->school);
        $card = ReportCard::where('student_id', $this->student->id)->firstOrFail();
        $this->assertSame(ReportCardStatus::Failed, $card->status);
        $this->actingInSchool($this->admin, $this->school)
            ->get("/report-cards?term_id={$this->term->id}&section_id={$this->section->id}")
            ->assertOk()->assertSee('No published results for this term yet.');
    }
}
