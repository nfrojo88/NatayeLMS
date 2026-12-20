<?php

namespace Tests\Feature\Assessment;

use App\Domains\Assessments\Actions\TakeQuiz;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAnswer;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Models\User;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class TimedQuizTest extends TestCase
{
    use BuildsAssessmentClass;

    private Assessment $quiz;

    private AssessmentQuestion $mc;

    private AssessmentQuestion $tf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();

        $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->offering->id}/assessments", [
            'title' => 'Timed quiz', 'term_id' => $this->term->id, 'assessment_type' => 'quiz', 'delivery' => 'online',
            'weight' => 20, 'closes_at' => '2026-12-12T09:00', 'time_limit_minutes' => 10, 'shuffle_questions' => '1', 'reveal_answers' => '1',
        ])->assertSessionHasNoErrors();
        $this->inSchool($this->school);
        $this->quiz = Assessment::latest('id')->firstOrFail();
        $this->assertSame(10, $this->quiz->time_limit_minutes);
        $this->assertTrue($this->quiz->shuffle_questions);

        $add = fn (array $q) => $this->actingInSchool($this->teacher, $this->school)
            ->post("/assessments/{$this->quiz->id}/questions", $q)->assertSessionHasNoErrors();
        $add(['question_type' => 'multiple_choice', 'question_text' => '2 + 2?', 'points' => 2, 'options' => ['3', '4', '5'], 'correct' => '1', 'explanation' => 'Two pairs make four.']);
        $add(['question_type' => 'true_false', 'question_text' => 'The sky is green.', 'points' => 1, 'correct' => 'false']);
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$this->quiz->id}/status", ['status' => 'scheduled'])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        [$this->mc, $this->tf] = AssessmentQuestion::orderBy('sequence')->get()->all();
    }

    public function test_answers_are_saved_and_submitted_when_time_runs_out(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/start")->assertRedirect();
        $this->inSchool($this->school);
        $attempt = AssessmentAttempt::sole();
        $this->assertTrue($attempt->deadline_at->equalTo(now()->addMinutes(10)));

        $page = $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$this->quiz->id}")->assertOk()
            ->assertSee('data-quiz-timer', false)->assertSee('0</span> / 2', false);
        $this->assertStringNotContainsString('Two pairs make four', $page->getContent());

        $this->actingInSchool($this->studentUser, $this->school)
            ->postJson("/learn/quizzes/{$this->quiz->id}/save", ['answers' => [$this->mc->id => '1']])
            ->assertOk()->assertJsonStructure(['saved_at']);

        // Saved answers are not waiting for the teacher to mark.
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$this->quiz->id}")->assertOk()->assertDontSee('Answers to mark');

        // The page comes back with the saved choice.
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$this->quiz->id}")
            ->assertSee('1</span> / 2', false)->assertSee('value="1" checked', false);

        // Time runs out while the student is away.
        $this->travel(12)->minutes();
        $this->actingInSchool($this->studentUser, $this->school)
            ->postJson("/learn/quizzes/{$this->quiz->id}/save", ['answers' => [$this->tf->id => 'false']])
            ->assertStatus(409)->assertJson(['expired' => true]);

        $this->inSchool($this->school);
        $attempt->refresh();
        $this->assertSame(AttemptStatus::Marked, $attempt->status);
        $this->assertEquals(2, (float) $attempt->total_score);
        $this->assertEquals(2, (float) AssessmentMark::where('student_id', $this->student->id)->value('score'));
        $this->assertNull(AssessmentAnswer::where('question_id', $this->tf->id)->value('answer_json')['value']);

        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/submit", ['answers' => []])->assertNotFound();
    }

    public function test_a_late_submission_within_grace_counts_and_the_command_closes_abandoned_attempts(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/start");
        $this->actingInSchool(User::findOrFail($this->classmate->user_id), $this->school)->post("/learn/quizzes/{$this->quiz->id}/start");
        $this->actingInSchool(User::findOrFail($this->classmate->user_id), $this->school)
            ->postJson("/learn/quizzes/{$this->quiz->id}/save", ['answers' => [$this->tf->id => 'false']])->assertOk();

        // Ten minutes and a few seconds: the automatic submit from a slow phone still counts.
        $this->travel(10 * 60 + 30)->seconds();
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/submit", [
            'answers' => [$this->mc->id => '1', $this->tf->id => 'false'],
        ])->assertSessionHasNoErrors()->assertSessionHas('status', 'Quiz submitted.');

        $this->travel(5)->minutes();
        $this->artisan('nataye:close-timed-quizzes')->expectsOutput('1 quiz attempts submitted.')->assertSuccessful();

        $this->inSchool($this->school);
        $this->assertEquals(3, (float) AssessmentMark::where('student_id', $this->student->id)->value('score'));
        $this->assertEquals(1, (float) AssessmentMark::where('student_id', $this->classmate->id)->value('score'));
    }

    public function test_released_marks_show_correct_answers_and_explanations(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/start");
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/submit", [
            'answers' => [$this->mc->id => '0', $this->tf->id => 'false'],
        ])->assertSessionHasNoErrors();

        // The teacher sees how the class did on each question.
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$this->quiz->id}")
            ->assertSee('0 of 1 students answered correctly (0%)')->assertSee('1 of 1 students answered correctly (100%)');

        $this->inSchool($this->school);
        AssessmentMark::create(['assessment_id' => $this->quiz->id, 'student_id' => $this->classmate->id, 'is_absent' => true]);
        foreach (['completed', 'graded', 'published'] as $status) {
            $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$this->quiz->id}/status", ['status' => $status])->assertSessionHasNoErrors();
        }

        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$this->quiz->id}")
            ->assertSee('1 / 3')->assertSee('Correct answer')->assertSee('Two pairs make four.');

        $this->inSchool($this->school);
        $this->quiz->update(['reveal_answers' => false]);
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/quizzes/{$this->quiz->id}")
            ->assertSee('1 / 3')->assertDontSee('Correct answer')->assertDontSee('Two pairs make four.');
    }

    public function test_shuffled_order_is_stable_for_a_student(): void
    {
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$this->quiz->id}/start");
        $this->inSchool($this->school);
        $attempt = AssessmentAttempt::sole();
        $quiz = $this->quiz->fresh()->load('questions');

        $first = TakeQuiz::questionsFor($quiz, $attempt)->pluck('id')->all();
        $this->assertSame($first, TakeQuiz::questionsFor($quiz, $attempt)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$this->mc->id, $this->tf->id], $first);

        $order = TakeQuiz::optionOrder($quiz, $this->mc, $attempt);
        $this->assertEqualsCanonicalizing([0, 1, 2], $order);
        $this->assertSame($order, TakeQuiz::optionOrder($quiz, $this->mc, $attempt));
    }
}
