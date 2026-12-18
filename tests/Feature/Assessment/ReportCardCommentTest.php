<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Actions\ResultWorkflow;
use App\Domains\Grading\Enums\ConductGrade;
use App\Domains\Grading\Models\ReportCard;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\Reporting\DataChecks;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class ReportCardCommentTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->buildClass();
        $this->section->update(['homeroom_membership_id' => $this->membershipOf($this->teacher, $this->school)->id]);
    }

    private function url(): string
    {
        return "/sections/{$this->section->id}/report-comments";
    }

    /**
     * @param  array<int, array{conduct?: string, comment?: string}>  $rows
     */
    private function save(User $user, array $rows): TestResponse
    {
        return $this->actingInSchool($user, $this->school)->put($this->url(), ['term_id' => $this->term->id, 'rows' => $rows]);
    }

    private function comment(int $studentId): ?ReportCardComment
    {
        $this->inSchool($this->school);

        return ReportCardComment::where('student_id', $studentId)->where('term_id', $this->term->id)->first();
    }

    public function test_the_homeroom_teacher_writes_conduct_and_comments(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/homeroom')->assertOk()->assertSee('Report card comments');
        $this->actingInSchool($this->teacher, $this->school)->get($this->url())->assertOk()
            ->assertSee($this->student->fullName())->assertSee('A — Excellent')->assertSee('Semester 1');

        $this->save($this->teacher, [
            $this->student->id => ['conduct' => 'A', 'comment' => '  Helpful and careful.  '],
            $this->classmate->id => ['conduct' => '', 'comment' => ''],
            999999 => ['conduct' => 'B', 'comment' => 'Not in this section'],
        ])->assertRedirect()->assertSessionHas('status', '1 comment saved.');

        $saved = $this->comment($this->student->id);
        $this->assertSame(ConductGrade::A, $saved->conduct);
        $this->assertSame('Helpful and careful.', $saved->comment);
        $this->assertSame($this->membershipOf($this->teacher, $this->school)->id, $saved->written_by_membership_id);
        $this->assertNull($this->comment($this->classmate->id));
        $this->assertSame(1, ReportCardComment::count());

        // Invalid grades and long comments are refused.
        $this->save($this->teacher, [$this->student->id => ['conduct' => 'E']])->assertSessionHasErrors('rows.'.$this->student->id.'.conduct');
        $this->save($this->teacher, [$this->student->id => ['comment' => str_repeat('a', 501)]])->assertSessionHasErrors('rows.'.$this->student->id.'.comment');

        // Clearing both removes the comment.
        $this->save($this->teacher, [$this->student->id => ['conduct' => '', 'comment' => ' ']])->assertSessionHasNoErrors();
        $this->assertNull($this->comment($this->student->id));

        // Other teachers cannot; staff who manage report cards can.
        $this->actingInSchool($this->otherTeacher, $this->school)->get($this->url())->assertForbidden();
        $this->save($this->otherTeacher, [$this->student->id => ['conduct' => 'D']])->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get($this->url())->assertForbidden();
        $this->save($this->admin, [$this->student->id => ['conduct' => 'B']])->assertSessionHasNoErrors();
        $this->assertSame(ConductGrade::B, $this->comment($this->student->id)->conduct);
    }

    public function test_comments_are_printed_on_the_report_card_and_locked_once_published(): void
    {
        $this->inSchool($this->school)->run($this->school, function () {
            $this->inSchool($this->school)->set($this->school, $this->membershipOf($this->admin, $this->school));
            $exam = app(SaveAssessment::class)->handle($this->offering, [
                'title' => 'Exam', 'term_id' => $this->term->id, 'assessment_type' => 'exam', 'delivery' => 'paper', 'max_score' => 100, 'weight' => 100,
            ]);
            app(RecordMarks::class)->handle($exam, [$this->student->id => ['score' => 80], $this->classmate->id => ['score' => 60]]);
            $exam->update(['status' => AssessmentStatus::Graded]);
            app(CalculateResults::class)->handle($this->offering, $this->term);
            app(ResultWorkflow::class)->approve($this->offering, $this->term);
            app(ResultWorkflow::class)->publish($this->offering, $this->term);
        });

        $this->save($this->teacher, [$this->student->id => ['conduct' => 'B', 'comment' => 'Works well with others.']])->assertSessionHasNoErrors();

        $generate = fn () => $this->actingInSchool($this->admin, $this->school)->post('/report-cards/generate', [
            'term_id' => $this->term->id, 'section_id' => $this->section->id,
        ])->assertSessionHasNoErrors();
        $generate();

        $this->inSchool($this->school);
        $card = ReportCard::where('student_id', $this->student->id)->firstOrFail();
        $this->assertSame('B', $card->summary_json['conduct']);
        $this->assertSame('Works well with others.', $card->summary_json['comment']);
        $this->assertSame($this->teacher->name, $card->summary_json['class_teacher']);
        $this->assertNull(ReportCard::where('student_id', $this->classmate->id)->firstOrFail()->summary_json['conduct']);

        $index = "/report-cards?term_id={$this->term->id}&section_id={$this->section->id}";
        $this->actingInSchool($this->admin, $this->school)->get($index)->assertOk()
            ->assertSee("Class teacher's comments")->assertSee('Not written');

        // The classmate's ready card has no comment yet.
        $check = collect(app(DataChecks::class)->run($this->admin))->firstWhere('title', "Report cards without a class teacher's comment");
        $this->assertSame(1, $check['count']);

        // A change after the card was made is flagged until it is generated again.
        $this->travel(5)->minutes();
        $this->save($this->teacher, [$this->student->id => ['conduct' => 'A', 'comment' => 'Works well with others.']]);
        $this->actingInSchool($this->teacher, $this->school)->get($this->url())->assertSee('Changed after the card was made');
        $generate();
        $this->assertSame('A', $card->fresh()->summary_json['conduct']);
        $this->actingInSchool($this->teacher, $this->school)->get($this->url())->assertDontSee('Changed after the card was made');

        // Published cards lock the comment.
        $this->actingInSchool($this->admin, $this->school)->post('/report-cards/publish', [
            'term_id' => $this->term->id, 'section_id' => $this->section->id,
        ])->assertSessionHasNoErrors();
        $this->save($this->teacher, [$this->student->id => ['conduct' => 'D', 'comment' => 'Changed']])->assertSessionHas('status', '0 comments saved.');
        $this->assertSame(ConductGrade::A, $this->comment($this->student->id)->conduct);
        $this->actingInSchool($this->teacher, $this->school)->get($this->url())->assertSee('Report card published')->assertSee('A — Excellent');
    }
}
