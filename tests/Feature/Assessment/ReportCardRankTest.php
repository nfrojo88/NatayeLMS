<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\People\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ReportCardRankTest extends TestCase
{
    use BuildsAssessmentClass;

    private Student $third;

    private Student $absent;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
        $this->third = $this->enrolledStudent($this->school, $this->section, User::factory()->create());
        $this->absent = $this->enrolledStudent($this->school, $this->section, User::factory()->create());

        $this->inSchool($this->school)->run($this->school, function () {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $exam = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Exam', 'term_id' => $this->term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
            ]);
            // The fourth student has no mark, which counts as 0.
            app(RecordMarks::class)->handle($exam, [
                $this->student->id => ['score' => 62], $this->classmate->id => ['score' => 88], $this->third->id => ['score' => 62],
            ]);
            $exam->update(['status' => AssessmentStatus::Graded]);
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

    private function summary(Student $student): array
    {
        $this->inSchool($this->school);

        return ReportCard::where('student_id', $student->id)->firstOrFail()->summary_json;
    }

    public function test_rank_is_left_off_unless_the_school_turns_it_on(): void
    {
        $this->generate();
        $this->assertArrayNotHasKey('rank', $this->summary($this->classmate));
        $this->actingInSchool($this->admin, $this->school)
            ->get("/report-cards?term_id={$this->term->id}&section_id={$this->section->id}")->assertDontSee('1 of 4');
    }

    public function test_students_are_ranked_by_average_and_ties_share_a_rank(): void
    {
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', [
            'name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['report_card_rank' => '1'],
        ])->assertSessionHasNoErrors();
        $this->assertTrue($this->school->fresh()->setting('report_card_rank'));

        // Joined after results were published: no results, no rank.
        $late = $this->enrolledStudent($this->school, $this->section, User::factory()->create());

        $this->generate();

        $this->assertSame([1, 4], [$this->summary($this->classmate)['rank'], $this->summary($this->classmate)['ranked_of']]);
        $this->assertSame(2, $this->summary($this->student)['rank']);
        $this->assertSame(2, $this->summary($this->third)['rank']);
        $this->assertSame(4, $this->summary($this->absent)['rank']);
        $this->assertArrayNotHasKey('rank', $this->summary($late));

        $this->actingInSchool($this->admin, $this->school)
            ->get("/report-cards?term_id={$this->term->id}&section_id={$this->section->id}")
            ->assertOk()->assertSee('1 of 4')->assertSee('2 of 4');

        // Teachers cannot change the setting.
        $this->actingInSchool($this->teacher, $this->school)->put('/school/settings', [
            'name' => 'X', 'timezone' => 'UTC', 'settings' => ['report_card_rank' => '0'],
        ])->assertForbidden();
    }
}
