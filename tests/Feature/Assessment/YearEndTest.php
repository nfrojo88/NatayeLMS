<?php

namespace Tests\Feature\Assessment;

use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Models\Term;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Enums\YearEndOutcome;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\People\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class YearEndTest extends TestCase
{
    use BuildsAssessmentClass;

    private Term $second;

    private Student $newcomer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
        $this->newcomer = $this->enrolledStudent($this->school, $this->section, User::factory()->create());

        $this->inSchool($this->school)->run($this->school, function () {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $this->second = app(CreateTerm::class)->handle($this->year, 'Semester 2', Carbon::parse('2027-02-01'), Carbon::parse('2027-07-15'));

            // Semester 1: 80 / 40 / 90; Semester 2: 70 / 50 and no mark for the newcomer.
            $this->exam($this->term, [$this->student->id => 80, $this->classmate->id => 40, $this->newcomer->id => 90]);
            $this->exam($this->second, [$this->student->id => 70, $this->classmate->id => 50]);
        });
    }

    /** @param array<int, int> $scores */
    private function exam(Term $term, array $scores): void
    {
        $exam = app(SaveAssessment::class)->handle($this->offering, [
            'title' => 'Exam '.$term->name, 'term_id' => $term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
        ]);
        app(RecordMarks::class)->handle($exam, collect($scores)->map(fn ($s) => ['score' => $s])->all());
        $exam->update(['status' => AssessmentStatus::Graded]);
        app(CalculateResults::class)->handle($this->offering, $term);
        app(ResultWorkflow::class)->approve($this->offering, $term);
        app(ResultWorkflow::class)->publish($this->offering, $term);
    }

    private function decision(Student $student): ?YearEndDecision
    {
        $this->inSchool($this->school);

        return YearEndDecision::where('student_id', $student->id)->first();
    }

    private function page(): string
    {
        return '/year-end?section_id='.$this->section->id;
    }

    public function test_year_end_results_suggest_and_record_decisions(): void
    {
        $this->actingInSchool($this->admin, $this->school)->get($this->page())->assertOk()
            ->assertSee('Semester 2')->assertSee('75.0%')->assertSee('45.0%')
            ->assertSee('Promoted')->assertSee('Repeats the grade');

        // A missing mark counts as 0, so the newcomer (90 then 0) averages 45 and repeats.
        $this->actingInSchool($this->admin, $this->school)->post("/year-end/{$this->section->id}/accept")
            ->assertRedirect()->assertSessionHas('status', '3 decisions saved.');
        $this->assertSame(YearEndOutcome::Promoted, $this->decision($this->student)->outcome);
        $this->assertEquals(75.0, (float) $this->decision($this->student)->average);
        $this->assertSame(YearEndOutcome::Repeats, $this->decision($this->classmate)->outcome);
        $this->assertSame(YearEndOutcome::Repeats, $this->decision($this->newcomer)->outcome);

        // Staff can overrule a suggestion, with a note, or clear a decision.
        $this->actingInSchool($this->admin, $this->school)->put("/year-end/{$this->section->id}", ['rows' => [
            $this->classmate->id => ['outcome' => 'promoted', 'note' => 'Passed the make-up exam'],
            $this->newcomer->id => ['outcome' => ''],
            $this->student->id => ['outcome' => 'promoted'],
        ]])->assertSessionHas('status', '2 decisions saved.');
        $this->assertSame('Passed the make-up exam', $this->decision($this->classmate)->note);
        $this->assertSame(YearEndOutcome::Promoted, $this->decision($this->classmate)->outcome);
        $this->assertNull($this->decision($this->newcomer));

        $this->actingInSchool($this->admin, $this->school)->put("/year-end/{$this->section->id}", ['rows' => [
            $this->student->id => ['outcome' => 'expelled'],
        ]])->assertSessionHasErrors('rows.'.$this->student->id.'.outcome');

        // The promotion screen shows decisions and leaves repeaters unticked.
        $this->actingInSchool($this->admin, $this->school)->put("/year-end/{$this->section->id}", ['rows' => [
            $this->newcomer->id => ['outcome' => 'repeats'],
        ]]);
        $promote = $this->actingInSchool($this->admin, $this->school)->get('/students/promote?from_section_id='.$this->section->id)->assertOk()
            ->assertSee('Repeats the grade')->getContent();
        $this->assertMatchesRegularExpression('/value="'.$this->newcomer->id.'"\s+class/', $promote);
        $this->assertMatchesRegularExpression('/value="'.$this->student->id.'"\s+checked/', $promote);

        // Teachers cannot see or decide.
        $this->actingInSchool($this->teacher, $this->school)->get($this->page())->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->post("/year-end/{$this->section->id}/accept")->assertForbidden();
    }

    public function test_pass_mark_setting_and_the_last_term_report_card(): void
    {
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', [
            'name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['pass_mark' => '40'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(40, $this->school->fresh()->setting('pass_mark'));
        $this->actingInSchool($this->admin, $this->school)->put('/school/settings', [
            'name' => $this->school->name, 'timezone' => 'UTC', 'settings' => ['pass_mark' => '120'],
        ])->assertSessionHasErrors('settings.pass_mark');

        // At 40% the classmate's 45% is enough.
        $this->actingInSchool($this->admin, $this->school)->post("/year-end/{$this->section->id}/accept");
        $this->assertSame(YearEndOutcome::Promoted, $this->decision($this->classmate)->outcome);

        foreach ([$this->term, $this->second] as $term) {
            $this->actingInSchool($this->admin, $this->school)->post('/report-cards/generate', [
                'term_id' => $term->id, 'section_id' => $this->section->id,
            ])->assertSessionHasNoErrors();
        }

        $this->inSchool($this->school);
        $first = ReportCard::where('student_id', $this->student->id)->where('term_id', $this->term->id)->firstOrFail();
        $last = ReportCard::where('student_id', $this->student->id)->where('term_id', $this->second->id)->firstOrFail();
        $this->assertArrayNotHasKey('year', $first->summary_json);
        $this->assertEquals(75.0, $last->summary_json['year']['average']);
        $this->assertSame('promoted', $last->summary_json['year']['outcome']);
        $this->assertSame(['Semester 1', 'Semester 2'], array_column($last->summary_json['year']['terms'], 'name'));
    }
}
