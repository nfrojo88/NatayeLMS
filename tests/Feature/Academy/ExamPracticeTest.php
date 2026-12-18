<?php

namespace Tests\Feature\Academy;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\TestCase;

class ExamPracticeTest extends TestCase
{
    private School $school;

    private User $nataye;

    private User $student;

    private const PASTE = <<<'TXT'
1. What is 2 + 3?
A. 4
B. 5
C. 6
D. 7
Answer: B
Explanation: 2 + 3 = 5.

2. Which is a prime number?
A) 9
B) 15
C) 17
D) 21
Answer: C

3. log₂ 8 equals
A. 2
B. 3
Answer: B
Explanation: 2³ = 8,
so the answer is 3.
TXT;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->nataye = User::factory()->create();
        $this->nataye->forceFill(['is_platform_admin' => true])->save();
        $this->student = $this->memberOf($this->school, SystemRoles::STUDENT);
    }

    private function set(SetKind $kind, bool $free = true, ?int $minutes = null): AcademyQuestionSet
    {
        $set = AcademyQuestionSet::create(['kind' => $kind, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Maths '.$kind->value,
            'year' => $kind === SetKind::PastPaper ? '2015 E.C.' : null, 'duration_minutes' => $minutes, 'is_free' => $free, 'is_published' => true]);
        $set->questions()->createMany([
            ['sequence' => 1, 'body' => 'What is 2 + 3?', 'options' => ['4', '5', '6', '7'], 'correct_option' => 1, 'explanation' => '2 + 3 = 5.'],
            ['sequence' => 2, 'body' => 'Which is prime?', 'options' => ['9', '15', '17', '21'], 'correct_option' => 2],
        ]);

        return $set;
    }

    public function test_nataye_admin_pastes_questions_and_publishes(): void
    {
        $this->actingInSchool($this->student, $this->school)->get('/platform/academy/practice')->assertForbidden();
        $this->actingAs($this->nataye)->post('/platform/academy/practice', ['kind' => 'mock', 'exam_level' => 'grade_12', 'subject' => 'Mathematics', 'title' => 'Mock 1'])
            ->assertSessionHasErrors('duration_minutes');
        $this->actingAs($this->nataye)->post('/platform/academy/practice', ['kind' => 'past_paper', 'exam_level' => 'grade_12', 'subject' => 'Mathematics', 'title' => 'Paper', 'duration_minutes' => 120])
            ->assertSessionHasErrors('year');
        $this->actingAs($this->nataye)->post('/platform/academy/practice', ['kind' => 'topic', 'exam_level' => 'grade_12', 'subject' => 'Mathematics', 'title' => 'Numbers', 'unit' => 'Unit 1'])
            ->assertSessionHasNoErrors();
        $set = AcademyQuestionSet::sole();

        // A broken block names the question and adds nothing.
        $this->actingAs($this->nataye)->post("/platform/academy/practice/{$set->id}/import", ['questions' => "1. Hello?\nA. yes\nB. no"])
            ->assertSessionHasErrors(['questions' => 'Question 1: the “Answer: B” line is missing.']);
        $this->actingAs($this->nataye)->post("/platform/academy/practice/{$set->id}/import", ['questions' => self::PASTE])
            ->assertSessionHas('status', '3 questions added.');
        $questions = $set->questions()->get();
        $this->assertSame(['What is 2 + 3?', ['4', '5', '6', '7'], 1, '2 + 3 = 5.'], [$questions[0]->body, $questions[0]->options, $questions[0]->correct_option, $questions[0]->explanation]);
        $this->assertSame([2, null], [$questions[1]->correct_option, $questions[1]->explanation]);
        $this->assertSame([['2', '3'], "2³ = 8,\nso the answer is 3."], [$questions[2]->options, $questions[2]->explanation]);

        // One question by hand: blank answer boxes are dropped and the right one follows.
        $this->actingAs($this->nataye)->post("/platform/academy/practice/{$set->id}/questions", ['body' => 'Pick C', 'options' => ['a', '', 'c', ''], 'correct_option' => 2])
            ->assertSessionHasNoErrors();
        $this->assertSame([['a', 'c'], 1, 4], [$set->questions()->get()->last()->options, $set->questions()->get()->last()->correct_option, $set->questions()->get()->last()->sequence]);
        $this->actingAs($this->nataye)->post("/platform/academy/practice/{$set->id}/questions", ['body' => 'Pick', 'options' => ['a', 'b', ''], 'correct_option' => 2])
            ->assertSessionHasErrors('correct_option');

        $this->actingAs($this->nataye)->put("/platform/academy/practice/{$set->id}", ['kind' => 'topic', 'exam_level' => 'grade_12', 'subject' => 'Mathematics', 'title' => 'Numbers', 'is_published' => '1', 'is_free' => '1'])
            ->assertSessionHasNoErrors();
        $this->actingInSchool($this->student, $this->school)->get('/academy/practice')->assertOk()->assertSee('Numbers')->assertSee('4 questions');
    }

    public function test_topic_practice_shows_each_answer_straight_away(): void
    {
        $set = $this->set(SetKind::Topic);
        [$first, $second] = $set->questions()->get()->all();

        $this->actingInSchool($this->student, $this->school)->post("/academy/practice/{$set->id}/start")->assertRedirect();
        $attempt = AcademyAttempt::sole();
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}")->assertOk()->assertSee('What is 2 + 3?')->assertSee('Question 1 of 2');

        $this->actingInSchool($this->student, $this->school)->post("/academy/attempts/{$attempt->id}/answer", ['question_id' => $first->id, 'chosen' => 0])
            ->assertRedirect("/academy/attempts/{$attempt->id}?q={$first->id}");
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}?q={$first->id}")
            ->assertSee('Not quite. The right answer is B.')->assertSee('2 + 3 = 5.');
        // Changing the answer afterwards does not count.
        $this->actingInSchool($this->student, $this->school)->post("/academy/attempts/{$attempt->id}/answer", ['question_id' => $first->id, 'chosen' => 1]);
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}")->assertSee('Which is prime?');

        $this->actingInSchool($this->student, $this->school)->post("/academy/attempts/{$attempt->id}/answer", ['question_id' => $second->id, 'chosen' => 2]);
        $this->assertSame([1, 2], [$attempt->refresh()->score, $attempt->total]);
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}?q={$second->id}")->assertSee('Correct! Well done.')->assertSee('See your score');
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}/result")->assertOk()->assertSee('1/2')->assertSee('50%');

        // Someone else's attempt is not found.
        $other = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->actingInSchool($other, $this->school)->get("/academy/attempts/{$attempt->id}/result")->assertNotFound();
        $this->actingInSchool($other, $this->school)->post("/academy/attempts/{$attempt->id}/answer", ['question_id' => $first->id, 'chosen' => 1])->assertNotFound();
    }

    public function test_timed_exams_are_marked_and_close_when_time_is_up(): void
    {
        $paper = $this->set(SetKind::PastPaper, false, 30);
        [$first, $second] = $paper->questions()->get()->all();

        // Locked without a subscription.
        $this->actingInSchool($this->student, $this->school)->get("/academy/practice/{$paper->id}")->assertOk()->assertSee('Subscribe to practise');
        $this->actingInSchool($this->student, $this->school)->post("/academy/practice/{$paper->id}/start")->assertRedirect('/academy/subscribe');

        $plan = AcademyPlan::create(['name' => 'School', 'audience' => Audience::School, 'months' => 12, 'price_birr' => 1]);
        AcademySubscription::create(['audience' => Audience::School, 'school_id' => $this->school->id, 'academy_plan_id' => $plan->id, 'starts_on' => '2026-12-01', 'ends_on' => '2027-11-30', 'source' => 'manual']);

        $this->actingInSchool($this->student, $this->school)->post("/academy/practice/{$paper->id}/start");
        $attempt = AcademyAttempt::sole();
        $this->assertSame('2026-12-10 07:30:00', $attempt->deadline_at->toDateTimeString());
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}")->assertOk()->assertSee('data-deadline', false)->assertSee('Which is prime?');

        // Starting again carries on with the same paper.
        $this->actingInSchool($this->student, $this->school)->post("/academy/practice/{$paper->id}/start")->assertRedirect("/academy/attempts/{$attempt->id}");

        $this->travel(20)->minutes();
        $this->actingInSchool($this->student, $this->school)->post("/academy/attempts/{$attempt->id}/submit", ['answers' => [$first->id => 1, $second->id => 0]])
            ->assertRedirect("/academy/attempts/{$attempt->id}/result");
        $this->assertSame(1, $attempt->refresh()->score);
        $this->actingInSchool($this->student, $this->school)->get("/academy/attempts/{$attempt->id}/result")->assertSee('1/2')->assertSee('Your answer');
        $this->actingInSchool($this->student, $this->school)->get('/academy/practice')->assertSee('Your best: 50%');

        // A second sitting left open past the time limit is handed in empty.
        $this->actingInSchool($this->student, $this->school)->post("/academy/practice/{$paper->id}/start");
        $late = AcademyAttempt::latest('id')->first();
        $this->travel(40)->minutes();
        $this->actingInSchool($this->student, $this->school)->post("/academy/attempts/{$late->id}/submit", ['answers' => [$first->id => 1, $second->id => 2]]);
        $this->assertSame([0, true], [$late->refresh()->score, $late->isFinished()]);
    }
}
