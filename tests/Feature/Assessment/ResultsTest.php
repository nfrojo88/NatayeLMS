<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\Grading\Models\GradingScale;
use App\Domains\Grading\Models\StudentSubjectResult;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ResultsTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    /**
     * @param  array<int, array{score?: float, absent?: bool}>  $marks
     */
    private function gradedAssessment(string $title, float $max, float $weight, array $marks): Assessment
    {
        return $this->inSchool($this->school)->run($this->school, function () use ($title, $max, $weight, $marks) {
            $assessment = app(SaveAssessment::class)->handle($this->offering, [
                'title' => $title, 'term_id' => $this->term->id, 'assessment_type' => 'test', 'delivery' => 'paper',
                'max_score' => $max, 'weight' => $weight,
            ]);
            app(RecordMarks::class)->handle($assessment, $marks);
            $assessment->update(['status' => AssessmentStatus::Graded]);

            return $assessment;
        });
    }

    private function results(): array
    {
        $this->inSchool($this->school);

        return StudentSubjectResult::all()->keyBy('student_id')->all();
    }

    private function act($user, string $uri, array $data = [])
    {
        return $this->actingInSchool($user, $this->school)->post($uri, $data + ['term_id' => $this->term->id]);
    }

    private function calculated(): void
    {
        $this->gradedAssessment('Test', 20, 40, [$this->student->id => ['score' => 18], $this->classmate->id => ['score' => 10]]);
        $this->gradedAssessment('Exam', 50, 60, [$this->student->id => ['score' => 40], $this->classmate->id => ['absent' => true]]);
        $this->act($this->teacher, "/classes/{$this->offering->id}/results/calculate")->assertSessionHasNoErrors();
    }

    public function test_results_are_the_weighted_average_of_graded_assessments(): void
    {
        // A draft assessment does not count.
        $this->inSchool($this->school)->run($this->school, fn () => app(SaveAssessment::class)->handle($this->offering, [
            'title' => 'Draft quiz', 'term_id' => $this->term->id, 'assessment_type' => 'quiz', 'delivery' => 'paper', 'max_score' => 10, 'weight' => 50,
        ]));

        $this->calculated();
        $results = $this->results();

        // (0.4 × 18/20 + 0.6 × 40/50) = 0.84
        $this->assertEquals(84.0, (float) $results[$this->student->id]->percentage);
        $this->assertSame('B', $results[$this->student->id]->grade_label);
        // Absent counts as 0: 0.4 × 10/20 = 0.2
        $this->assertEquals(20.0, (float) $results[$this->classmate->id]->percentage);
        $this->assertSame('F', $results[$this->classmate->id]->grade_label);

        $this->actingInSchool($this->teacher, $this->school)
            ->get("/classes/{$this->offering->id}/results?term_id={$this->term->id}")
            ->assertOk()->assertSee('84.0');
    }

    public function test_calculation_needs_graded_assessments(): void
    {
        $this->act($this->teacher, "/classes/{$this->offering->id}/results/calculate")->assertSessionHasErrors('results');
    }

    public function test_approval_locks_marks_and_publishing_shows_results(): void
    {
        $this->calculated();

        $this->act($this->teacher, "/classes/{$this->offering->id}/results/transition", ['action' => 'approve'])->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->put("/classes/{$this->offering->id}/results/remarks", [
            'term_id' => $this->term->id,
            'remarks' => [$this->results()[$this->student->id]->id => 'Excellent effort'],
        ])->assertSessionHasNoErrors();

        // Publishing needs approval first.
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'publish'])->assertSessionHasErrors('results');
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'approve'])->assertSessionHasNoErrors();

        // Locked: no recalculation, no new marks, no reopening.
        $this->act($this->teacher, "/classes/{$this->offering->id}/results/calculate")->assertSessionHasErrors('results');
        $this->inSchool($this->school);
        $exam = Assessment::where('title', 'Exam')->firstOrFail();
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$exam->id}/status", ['status' => 'completed'])->assertSessionHasErrors('status');

        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/results')->assertDontSee('Excellent effort');

        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->assertSame(ResultStatus::Published, $this->results()[$this->student->id]->status);
        $this->assertTrue(DatabaseNotification::where('notifiable_id', $this->studentUser->id)->exists());

        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/results')
            ->assertOk()->assertSee('Excellent effort')->assertSee('84.0 %');

        $this->actingInSchool($this->admin, $this->school)->get("/results?term_id={$this->term->id}")->assertOk()->assertSee('2 published');
    }

    public function test_return_to_draft_unlocks(): void
    {
        $this->calculated();
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'return'])->assertSessionHasNoErrors();
        $this->act($this->teacher, "/classes/{$this->offering->id}/results/calculate")->assertSessionHasNoErrors();
        $this->assertSame(ResultStatus::Draft, $this->results()[$this->student->id]->status);
    }

    public function test_correction_after_publishing_is_audited_and_recalculated(): void
    {
        $this->calculated();
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'approve']);
        $this->act($this->admin, "/classes/{$this->offering->id}/results/transition", ['action' => 'publish']);

        $this->inSchool($this->school);
        $exam = Assessment::where('title', 'Exam')->firstOrFail();

        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$exam->id}/correct", [
            'student_id' => $this->classmate->id, 'score' => 25, 'reason' => 'Sat the exam late',
        ])->assertForbidden();

        $this->actingInSchool($this->admin, $this->school)->post("/assessments/{$exam->id}/correct", [
            'student_id' => $this->classmate->id, 'score' => 25,
        ])->assertSessionHasErrors('reason');

        $this->actingInSchool($this->admin, $this->school)->post("/assessments/{$exam->id}/correct", [
            'student_id' => $this->classmate->id, 'score' => 25, 'reason' => 'Sat the exam late',
        ])->assertSessionHasNoErrors();

        // 0.4 × 10/20 + 0.6 × 25/50 = 0.5
        $result = $this->results()[$this->classmate->id];
        $this->assertEquals(50.0, (float) $result->percentage);
        $this->assertSame(ResultStatus::Published, $result->status);
        $this->assertTrue(AuditLog::where('action', 'assessment_marks.corrected')->exists());
        $this->assertTrue(AuditLog::where('action', 'student_subject_results.corrected')->exists());
    }

    public function test_grading_scales_must_cover_zero_to_one_hundred(): void
    {
        $post = fn (array $bands) => $this->actingInSchool($this->admin, $this->school)->post('/grading', ['name' => 'Pass/Fail', 'bands' => $bands]);

        $post([['label' => 'P', 'min_percent' => 50, 'max_percent' => 100], ['label' => 'F', 'min_percent' => 0, 'max_percent' => 50]])
            ->assertSessionHasErrors('bands');
        $post([['label' => 'P', 'min_percent' => 60, 'max_percent' => 100], ['label' => 'F', 'min_percent' => 0, 'max_percent' => 49.99]])
            ->assertSessionHasErrors('bands');
        $post([['label' => 'P', 'min_percent' => 50, 'max_percent' => 100], ['label' => 'F', 'min_percent' => 0, 'max_percent' => 49.99], ['label' => '']])
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $scale = GradingScale::where('name', 'Pass/Fail')->firstOrFail();
        $this->assertFalse($scale->is_default);

        $this->actingInSchool($this->admin, $this->school)->post("/grading/{$scale->id}/default")->assertSessionHasNoErrors();
        $this->assertSame('P', GradingScale::default()->bandFor(50)->label);
        $this->actingInSchool($this->teacher, $this->school)->get('/grading')->assertForbidden();
    }
}
