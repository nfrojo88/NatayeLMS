<?php

namespace Tests\Feature\Learning;

use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonCheckResult;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\Learning\Models\LessonQuestion;
use App\Domains\Tenancy\CurrentSchool;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class LessonCheckTest extends TestCase
{
    use BuildsAssessmentClass;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();

        app(CurrentSchool::class)->run($this->school, function () {
            $course = app(CreateCourseForOffering::class)->handle($this->offering)->course;
            $course->update(['status' => 'published']);
            $unit = $course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);
            $this->lesson = $unit->lessons()->create(['title' => 'Counting', 'sequence' => 1, 'is_published' => true, 'published_at' => now(), 'content_body' => 'Count things.']);
        });
    }

    private function addQuestions(): array
    {
        $add = fn (array $q) => $this->actingInSchool($this->teacher, $this->school)
            ->post("/lessons/{$this->lesson->id}/questions", $q)->assertSessionHasNoErrors();
        $add(['question_text' => 'After 7 comes?', 'options' => ['6', '8', '9', ''], 'correct' => '1', 'explanation' => 'Count up: 6, 7, 8.']);
        $add(['question_text' => 'How many legs on a chair?', 'options' => ['3', '4'], 'correct' => '1']);
        $add(['question_text' => 'Point to each object…', 'options' => ['once', 'twice'], 'correct' => '0']);

        $this->inSchool($this->school);

        return LessonQuestion::orderBy('sequence')->pluck('id')->all();
    }

    public function test_teacher_adds_questions_and_checks_choices(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$this->lesson->id}/questions", [
            'question_text' => 'Only one choice', 'options' => ['8', ''], 'correct' => '0',
        ])->assertSessionHasErrors('options');

        $ids = $this->addQuestions();
        $this->assertCount(3, $ids);
        $this->assertSame(['6', '8', '9'], LessonQuestion::find($ids[0])->options());

        $this->actingInSchool($this->otherTeacher, $this->school)->post("/lessons/{$this->lesson->id}/questions", [
            'question_text' => 'Not my class', 'options' => ['a', 'b'], 'correct' => '0',
        ])->assertForbidden();

        $this->actingInSchool($this->teacher, $this->school)->get("/lessons/{$this->lesson->id}/edit")
            ->assertOk()->assertSee('Check your understanding (3)')->assertSee('Count up: 6, 7, 8.');
    }

    public function test_student_must_pass_the_check_to_complete_the_lesson(): void
    {
        [$q1, $q2, $q3] = $this->addQuestions();

        $page = $this->actingInSchool($this->studentUser, $this->school)->get("/learn/lessons/{$this->lesson->id}")
            ->assertOk()->assertSee('Check your understanding')->assertSee('Pass the check above to complete this lesson');
        $this->assertStringNotContainsString('Count up: 6, 7, 8.', $page->getContent());

        // "Mark as complete" is refused while the check is not passed.
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/lessons/{$this->lesson->id}/complete");
        $this->inSchool($this->school);
        $this->assertFalse(LessonProgress::where('student_id', $this->student->id)->sole()->isCompleted());

        // One of three: feedback with the explanation, not completed.
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/lessons/{$this->lesson->id}/check", [
            'answers' => [$q1 => '0', $q2 => '1', $q3 => '1'],
        ])->assertSessionHas('status', '1 of 3 correct. Read the explanations, then try again.');
        $this->actingInSchool($this->studentUser, $this->school)->get("/learn/lessons/{$this->lesson->id}")
            ->assertSee('Correct answer')->assertSee('Count up: 6, 7, 8.')->assertSee('Try again');

        $this->inSchool($this->school);
        $this->assertFalse(LessonProgress::where('student_id', $this->student->id)->sole()->isCompleted());

        // Three of three: passed and completed; the best score is kept.
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/lessons/{$this->lesson->id}/check", [
            'answers' => [$q1 => '1', $q2 => '1', $q3 => '0'],
        ])->assertSessionHas('status', 'Well done: 3 of 3 correct. Lesson completed.');
        $this->actingInSchool($this->studentUser, $this->school)->post("/learn/lessons/{$this->lesson->id}/check", [
            'answers' => [$q1 => '0'],
        ]);

        $this->inSchool($this->school);
        $result = LessonCheckResult::sole();
        $this->assertSame(3, $result->attempts);
        $this->assertSame(3, $result->best_score);
        $this->assertSame(0, $result->score);
        $this->assertNotNull($result->passed_at);
        $this->assertTrue(LessonProgress::where('student_id', $this->student->id)->sole()->isCompleted());

        $this->actingInSchool($this->teacher, $this->school)->get("/lessons/{$this->lesson->id}/edit")
            ->assertSee('1 students tried · 1 passed · average best score 100%');
    }
}
