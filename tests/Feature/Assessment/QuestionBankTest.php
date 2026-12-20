<?php

namespace Tests\Feature\Assessment;

use App\Domains\Access\SystemRoles;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\Assessments\Models\QuestionBankItem;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use BuildsAssessmentClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
    }

    private function quiz(string $title): Assessment
    {
        $this->actingInSchool($this->teacher, $this->school)->post("/classes/{$this->offering->id}/assessments", [
            'title' => $title, 'term_id' => $this->term->id, 'assessment_type' => 'quiz', 'delivery' => 'online',
            'weight' => 10, 'closes_at' => '2026-12-12T09:00', 'reveal_answers' => '1',
        ])->assertSessionHasNoErrors();
        $this->inSchool($this->school);

        return Assessment::latest('id')->firstOrFail();
    }

    public function test_teachers_keep_quiz_questions_and_reuse_them_in_another_quiz(): void
    {
        $first = $this->quiz('Week 1 quiz');
        $add = fn (array $q) => $this->actingInSchool($this->teacher, $this->school)
            ->post("/assessments/{$first->id}/questions", $q)->assertSessionHasNoErrors();
        $add(['question_type' => 'multiple_choice', 'question_text' => '2 + 2?', 'points' => 2, 'options' => ['3', '4', '5'], 'correct' => '1', 'explanation' => 'Two pairs.']);
        $add(['question_type' => 'true_false', 'question_text' => 'The sky is green.', 'points' => 1, 'correct' => 'false']);

        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$first->id}/bank/keep", ['topic' => 'Adding'])
            ->assertSessionHas('status', '2 questions saved to the bank.');
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$first->id}/bank/keep")
            ->assertSessionHas('status', 'These questions are already in the bank.');

        // A question written straight into the bank, for any grade.
        $this->actingInSchool($this->teacher, $this->school)->post('/question-bank', [
            'subject_id' => $this->offering->subject_id, 'topic' => 'Adding', 'difficulty' => 'hard',
            'question_type' => 'short_answer', 'question_text' => '9 + 8 = ?', 'points' => 3, 'accepted' => '17 | seventeen',
        ])->assertSessionHasNoErrors()->assertRedirect();
        // Another subject's question never shows for this class.
        $english = $this->subject($this->school, 'English', 'ENG');
        $this->actingInSchool($this->teacher, $this->school)->post('/question-bank', [
            'subject_id' => $english->id, 'question_type' => 'true_false', 'question_text' => 'Cat is a noun.', 'points' => 1, 'correct' => 'true',
        ])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        $this->assertSame(4, QuestionBankItem::count());
        $this->assertSame(['Adding'], QuestionBankItem::whereNotNull('topic')->distinct()->pluck('topic')->all());
        $shortAnswer = QuestionBankItem::where('question_text', '9 + 8 = ?')->sole();
        $this->assertSame(['17', 'seventeen'], $shortAnswer->answer_key_json['accepted']);
        $englishItem = QuestionBankItem::where('subject_id', $english->id)->sole();

        $this->actingInSchool($this->otherTeacher, $this->school)->get('/question-bank?subject_id='.$this->offering->subject_id)->assertOk()
            ->assertSee('2 + 2?')->assertSee('9 + 8 = ?')->assertDontSee('Cat is a noun.')->assertSee('Not used in a quiz yet');

        // A second quiz built from the bank.
        $second = $this->quiz('Week 2 quiz');
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$second->id}/bank")->assertOk()
            ->assertSee('2 + 2?')->assertSee('9 + 8 = ?')->assertDontSee('Cat is a noun.');

        $mc = QuestionBankItem::where('question_text', '2 + 2?')->sole();
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/bank", ['items' => [$mc->id, $englishItem->id]])
            ->assertRedirect("/assessments/{$second->id}")->assertSessionHas('status', '1 question added from the bank.');
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/bank", ['items' => [$mc->id]])
            ->assertSessionHas('status', '0 questions added from the bank.');
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/bank/draw", ['count' => 10, 'topic' => 'Adding'])
            ->assertSessionHas('status', '2 questions added from the bank.');
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/bank/draw", ['count' => 10])
            ->assertSessionHasErrors('count');

        $this->inSchool($this->school);
        $copies = AssessmentQuestion::where('assessment_id', $second->id)->orderBy('sequence')->get();
        $this->assertSame('2 + 2?', $copies[0]->question_text);
        $this->assertEqualsCanonicalizing(['2 + 2?', 'The sky is green.', '9 + 8 = ?'], $copies->pluck('question_text')->all());
        $this->assertSame('Two pairs.', $copies[0]->explanation);
        $this->assertEquals(6, (float) $second->fresh()->max_score);
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$second->id}")->assertOk()->assertSee('From the bank');

        // Changing the bank item leaves the quiz copy as it was.
        $this->actingInSchool($this->teacher, $this->school)->put("/question-bank/{$mc->id}", [
            'subject_id' => $this->offering->subject_id, 'question_type' => 'multiple_choice', 'question_text' => '2 + 2 = ?',
            'points' => 2, 'options' => ['3', '4', '5'], 'correct' => '1',
        ])->assertSessionHasNoErrors();
        $this->inSchool($this->school);
        $this->assertSame('2 + 2 = ?', $mc->fresh()->question_text);
        $this->assertSame('2 + 2?', $copies[0]->fresh()->question_text);

        // Only the author, or staff who approve results, can change an item.
        $this->actingInSchool($this->otherTeacher, $this->school)->get("/question-bank/{$mc->id}/edit")->assertForbidden();
        $this->actingInSchool($this->otherTeacher, $this->school)->delete("/question-bank/{$mc->id}")->assertForbidden();
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);
        $this->actingInSchool($director, $this->school)->get("/question-bank/{$mc->id}/edit")->assertOk();
        $this->actingInSchool($director, $this->school)->delete("/question-bank/{$mc->id}")->assertRedirect();
        $this->inSchool($this->school);
        $this->assertNull($copies[0]->fresh()->bank_item_id);
        $this->assertSame('2 + 2?', $copies[0]->fresh()->question_text);

        // Once the quiz is open, nothing more can be added.
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/status", ['status' => 'scheduled'])->assertSessionHasNoErrors();
        $this->actingInSchool($this->teacher, $this->school)->get("/assessments/{$second->id}/bank")->assertRedirect("/assessments/{$second->id}");
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$second->id}/bank", ['items' => [$shortAnswer->id]])
            ->assertSessionHasErrors('question_text');
    }

    public function test_results_are_counted_for_each_bank_question(): void
    {
        $quiz = $this->quiz('Bank quiz');
        $this->inSchool($this->school);
        $right = QuestionBankItem::create([
            'subject_id' => $this->offering->subject_id, 'question_type' => 'multiple_choice', 'question_text' => '3 + 3?',
            'points' => 1, 'options_json' => ['5', '6'], 'answer_key_json' => ['correct' => 1], 'created_by' => $this->teacher->id,
        ]);
        $hard = QuestionBankItem::create([
            'subject_id' => $this->offering->subject_id, 'question_type' => 'true_false', 'question_text' => 'Zero is odd.',
            'points' => 1, 'answer_key_json' => ['correct' => false], 'created_by' => $this->teacher->id,
        ]);
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$quiz->id}/bank", ['items' => [$right->id, $hard->id]]);
        $this->actingInSchool($this->teacher, $this->school)->post("/assessments/{$quiz->id}/status", ['status' => 'scheduled'])->assertSessionHasNoErrors();

        $this->inSchool($this->school);
        [$q1, $q2] = AssessmentQuestion::where('assessment_id', $quiz->id)->orderBy('sequence')->get()->all();
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/start");
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/quizzes/{$quiz->id}/submit", [
            'answers' => [$q1->id => '1', $q2->id => 'true'],
        ])->assertSessionHasNoErrors();

        $this->actingInSchool($this->teacher, $this->school)->get('/question-bank')->assertOk()
            ->assertSee('Used in 1 quiz')
            ->assertSee('1 of 1 answers correct (100%)')
            ->assertSee('0 of 1 answers correct (0%)')
            ->assertSee('students find this hard');
    }

    public function test_only_staff_who_set_tests_see_the_bank_and_schools_are_kept_apart(): void
    {
        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get('/question-bank')->assertForbidden();
        $this->actingInSchool($this->studentUser, $this->school)->get('/question-bank')->assertForbidden();

        $other = School::factory()->create();
        $otherTeacher = $this->memberOf($other, SystemRoles::TEACHER);
        $subject = $this->subject($other);
        $item = app(CurrentSchool::class)->run($other, fn () => QuestionBankItem::create([
            'subject_id' => $subject->id, 'question_type' => 'true_false', 'question_text' => 'Other school question',
            'points' => 1, 'answer_key_json' => ['correct' => true], 'created_by' => $otherTeacher->id,
        ]));

        $this->actingInSchool($this->teacher, $this->school)->get('/question-bank')->assertOk()->assertDontSee('Other school question');
        $this->actingInSchool($this->teacher, $this->school)->get("/question-bank/{$item->id}/edit")->assertNotFound();

        // Another school's subject cannot be chosen.
        $this->actingInSchool($this->teacher, $this->school)->post('/question-bank', [
            'subject_id' => $subject->id, 'question_type' => 'true_false', 'question_text' => 'x', 'points' => 1, 'correct' => 'true',
        ])->assertSessionHasErrors('subject_id');
    }
}
