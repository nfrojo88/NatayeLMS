<?php

namespace Tests\Feature\Assessment;

use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAnswer;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\Models\AssessmentQuestion;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    private function createAssessment(array $data = []): Assessment
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post("/classes/{$this->offering->id}/assessments", $data + [
                'title' => 'Unit test', 'term_id' => $this->term->id, 'assessment_type' => 'test',
                'delivery' => 'paper', 'max_score' => 20, 'weight' => 50,
            ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);

        return Assessment::latest('id')->firstOrFail();
    }

    private function changeStatus(Assessment $assessment, string $status)
    {
        return $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$assessment->id}/status", ['status' => $status]);
    }

    public function test_paper_marks_workflow(): void
    {
        $test = $this->createAssessment();

        $this->actingInSchool($this->teacher, $this->school)->put("/assessments/{$test->id}/marks", [
            'marks' => [$this->student->id => ['score' => 25]],
        ])->assertSessionHasErrors("marks.{$this->student->id}.score");

        $this->actingInSchool($this->teacher, $this->school)->put("/assessments/{$test->id}/marks", [
            'marks' => [$this->student->id => ['score' => 15]],
        ])->assertSessionHasNoErrors();

        $this->changeStatus($test, 'scheduled')->assertSessionHasNoErrors();
        $this->changeStatus($test, 'completed')->assertSessionHasNoErrors();
        // The classmate has no mark yet.
        $this->changeStatus($test, 'graded')->assertSessionHasErrors('status');

        $this->actingInSchool($this->teacher, $this->school)->put("/assessments/{$test->id}/marks", [
            'marks' => [$this->classmate->id => ['absent' => '1']],
        ])->assertSessionHasNoErrors();
        $this->changeStatus($test, 'graded')->assertSessionHasNoErrors();

        // Final marks are locked.
        $this->actingInSchool($this->teacher, $this->school)->put("/assessments/{$test->id}/marks", [
            'marks' => [$this->student->id => ['score' => 20]],
        ])->assertSessionHasErrors('marks');

        $this->changeStatus($test, 'published')->assertSessionHasNoErrors();
        $this->assertSame(1, DatabaseNotification::where('notifiable_id', $this->studentUser->id)->count());
        $this->actingInSchool($this->studentUser, $this->school)->get('/learn/results')->assertSee('Unit test')->assertSee('15 / 20');

        $this->actingInSchool($this->otherTeacher, $this->school)->get("/assessments/{$test->id}")->assertForbidden();
    }

    public function test_online_quiz_is_marked_automatically_and_by_hand(): void
    {
        $quiz = $this->createAssessment(['title' => 'Quick quiz', 'delivery' => 'online', 'max_score' => null, 'closes_at' => '2026-12-20T10:00']);

        $add = fn (array $q) => $this->actingInSchool($this->teacher, $this->school)
            ->post("/assessments/{$quiz->id}/questions", $q)->assertSessionHasNoErrors();
        $add(['question_type' => 'multiple_choice', 'question_text' => '2 + 2?', 'points' => 2, 'options' => ['3', '4', '5'], 'correct' => '1']);
        $add(['question_type' => 'true_false', 'question_text' => 'The sky is green.', 'points' => 1, 'correct' => 'false']);
        $add(['question_type' => 'short_answer', 'question_text' => 'Why does it rain?', 'points' => 3, 'accepted' => '']);

        $this->assertEquals(6, (float) $quiz->fresh()->max_score);

        // Students cannot see a draft quiz.
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$quiz->id}")->assertNotFound();

        $this->changeStatus($quiz, 'scheduled')->assertSessionHasNoErrors();

        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/start")->assertRedirect();
        $page = $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$quiz->id}")->assertOk()->assertSee('2 + 2?');
        $this->assertStringNotContainsString('answer_key', $page->getContent());

        // Questions are frozen once scheduled.
        $add2 = $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$quiz->id}/questions", [
            'question_type' => 'true_false', 'question_text' => 'Late question', 'points' => 1, 'correct' => 'true',
        ]);
        $add2->assertSessionHasErrors('question_text');

        $this->inSchool($this->school);
        [$mc, $tf, $sa] = AssessmentQuestion::orderBy('sequence')->get()->all();
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/submit", [
            'answers' => [$mc->id => '1', $tf->id => 'true', $sa->id => 'Clouds get heavy.'],
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertNull(AssessmentMark::where('student_id', $this->student->id)->first());
        $answer = AssessmentAnswer::where('question_id', $sa->id)->firstOrFail();
        $this->assertNull($answer->score_awarded);

        $this->actingInSchool($this->teacher, $this->school)->put("/answers/{$answer->id}/mark", ['score' => 4])->assertSessionHasErrors('score');
        $this->actingInSchool($this->teacher, $this->school)->put("/answers/{$answer->id}/mark", ['score' => 2.5])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertEquals(4.5, (float) AssessmentMark::where('student_id', $this->student->id)->value('score'));

        // A second attempt is refused.
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/submit", ['answers' => []])->assertNotFound();
    }

    public function test_quiz_cannot_be_started_after_it_closes(): void
    {
        $quiz = $this->createAssessment(['title' => 'Closed quiz', 'delivery' => 'online', 'max_score' => null, 'closes_at' => '2026-12-11T10:00']);
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$quiz->id}/questions", [
            'question_type' => 'true_false', 'question_text' => 'Yes?', 'points' => 1, 'correct' => 'true',
        ]);
        $this->changeStatus($quiz, 'scheduled')->assertSessionHasNoErrors();
        $this->travelTo(now()->addDays(3));

        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/start")->assertSessionHasErrors('answers');
        $this->assertSame(AssessmentStatus::Scheduled, $quiz->fresh()->status);
    }

    public function test_term_must_belong_to_the_class_year(): void
    {
        $other = $this->currentYear($this->school, '2027/28', '2027-09-01', '2028-07-15');
        $term = $this->inSchool($this->school)->run($this->school, fn () => app(CreateTerm::class)
            ->handle($other, 'Term X', Carbon::parse('2027-09-01'), Carbon::parse('2028-01-31')));

        $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->offering->id}/assessments", [
            'title' => 'Wrong', 'term_id' => $term->id, 'assessment_type' => 'test', 'delivery' => 'paper', 'max_score' => 20, 'weight' => 50,
        ])->assertSessionHasErrors('term_id');
    }
}
