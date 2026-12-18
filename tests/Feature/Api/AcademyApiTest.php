<?php

namespace Tests\Feature\Api;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AcademyApiTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $student;

    private User $parent;

    private User $nataye;

    private AcademyPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->nataye = User::factory()->create();
        $this->nataye->forceFill(['is_platform_admin' => true])->save();
        $this->student = User::factory()->create(['name' => 'Abel Student']);
        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);
        $student = $this->enrolledStudent($this->school, $this->section($this->school, $this->currentYear($this->school)), $this->student);
        app(CurrentSchool::class)->run($this->school, function () use ($student) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now()]);
        });
        $this->plan = AcademyPlan::create(['name' => 'Student · 3 months', 'audience' => Audience::Student, 'months' => 3, 'price_birr' => 450]);
    }

    /**
     * Each call is a fresh app request: no remembered user or headers.
     */
    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    private function set(SetKind $kind, bool $free): AcademyQuestionSet
    {
        $set = AcademyQuestionSet::create(['kind' => $kind, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Maths '.$kind->value,
            'duration_minutes' => $kind->isTimed() ? 30 : null, 'is_free' => $free, 'is_published' => true]);
        $set->questions()->createMany([
            ['sequence' => 1, 'body' => 'What is 2 + 3?', 'options' => ['4', '5', '6', '7'], 'correct_option' => 1, 'explanation' => '2 + 3 = 5.'],
            ['sequence' => 2, 'body' => 'Which is prime?', 'options' => ['9', '15', '17', '21'], 'correct_option' => 2],
        ]);

        return $set;
    }

    public function test_status_codes_and_payment_requests(): void
    {
        $this->as($this->student)->getJson('/api/v1/academy')->assertOk()
            ->assertJsonPath('data.has_access', false)->assertJsonPath('data.buys_for', 'self')
            ->assertJsonPath('data.plans.0.price_birr', 450)->assertJsonPath('data.subscription', null);

        $code = app(Academy::class)->generateCodes($this->plan, 2, 'Cards', null, $this->nataye);
        $this->as($this->student)->postJson('/api/v1/academy/redeem', ['code' => 'NAT-0000-0000'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->as($this->student)->postJson('/api/v1/academy/redeem', ['code' => strtolower($code[0]->code)])->assertCreated()
            ->assertJsonPath('data.subscription.ends_on', '2027-03-09');
        $this->as($this->student)->getJson('/api/v1/academy')->assertJsonPath('data.has_access', true)->assertJsonPath('data.subscription.audience', 'student');

        // A parent pays for a child; the child must be named.
        $this->as($this->parent)->getJson('/api/v1/academy')->assertJsonPath('data.buys_for', 'child')->assertJsonPath('data.children.0.name', 'Abel Student');
        $this->as($this->parent)->postJson('/api/v1/academy/requests', ['academy_plan_id' => $this->plan->id, 'phone' => '+251911000009'])
            ->assertUnprocessable()->assertJsonValidationErrors('student_user_id');
        $this->as($this->parent)->postJson('/api/v1/academy/requests', ['academy_plan_id' => $this->plan->id, 'phone' => '+251911000009', 'student_user_id' => $this->student->id, 'payment_reference' => 'TB1'])
            ->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertSame($this->student->id, AcademySubscriptionRequest::sole()->user_id);
        $this->as($this->parent)->getJson('/api/v1/academy')->assertJsonPath('data.requests.0.for', 'Abel Student');

        // Staff who are not parents or students do not buy student plans.
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->as($teacher)->getJson('/api/v1/academy')->assertJsonPath('data.can_buy', false)->assertJsonCount(0, 'data.plans');
        $this->as($teacher)->postJson('/api/v1/academy/redeem', ['code' => $code[1]->code])->assertForbidden();
    }

    public function test_courses_lessons_and_locks(): void
    {
        $course = AcademyCourse::create(['title' => 'Grade 12 Maths', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'is_published' => true]);
        $sample = $course->lessons()->create(['title' => 'Sample', 'body' => '**Free** notes', 'sequence' => 1, 'is_free' => true, 'video_provider' => 'youtube', 'provider_video_id' => 'abcdefghijk']);
        $locked = $course->lessons()->create(['title' => 'Locked', 'body' => 'Paid notes', 'sequence' => 2]);
        $draft = AcademyCourse::create(['title' => 'Draft', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Physics']);

        $this->as($this->student)->getJson('/api/v1/academy/courses')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.lessons_count', 2);
        $this->as($this->student)->getJson("/api/v1/academy/courses/{$draft->id}")->assertNotFound();
        $this->as($this->student)->getJson("/api/v1/academy/courses/{$course->id}")->assertOk()
            ->assertJsonPath('data.lessons.0.is_open', true)->assertJsonPath('data.lessons.1.is_open', false);

        $this->as($this->student)->getJson("/api/v1/academy/lessons/{$sample->id}")->assertOk()
            ->assertJsonPath('data.video.youtube_id', 'abcdefghijk')->assertJsonPath('data.next_id', $locked->id)
            ->assertJsonPath('data.body_html', "<p><strong>Free</strong> notes</p>\n");
        $this->as($this->student)->getJson("/api/v1/academy/lessons/{$locked->id}")->assertStatus(402)->assertJsonPath('code', 'subscription_required');
        $this->as($this->student)->postJson("/api/v1/academy/lessons/{$locked->id}/complete")->assertStatus(402);
        $this->as($this->student)->getJson("/api/v1/academy/lessons/{$locked->id}/stream")->assertStatus(402);

        $this->as($this->student)->postJson("/api/v1/academy/lessons/{$sample->id}/complete")->assertOk()->assertJsonPath('data.progress.done', 1);
        $this->as($this->student)->getJson('/api/v1/academy/courses')->assertJsonPath('data.0.lessons_done', 1)->assertJsonPath('data.0.percent', 50);
        $this->as($this->student)->getJson("/api/v1/academy/lessons/{$sample->id}/stream")->assertNotFound();
    }

    public function test_practice_reveals_answers_only_when_allowed(): void
    {
        $topic = $this->set(SetKind::Topic, true);
        $paper = $this->set(SetKind::PastPaper, false);
        [$first, $second] = $paper->questions()->get()->all();

        $open = collect($this->as($this->student)->getJson('/api/v1/academy/practice')->assertOk()->assertJsonCount(2, 'data')->json('data'))->pluck('is_open', 'id');
        $this->assertSame([$topic->id => true, $paper->id => false], $open->sortKeys()->all());
        $this->as($this->student)->postJson("/api/v1/academy/practice/{$paper->id}/start")->assertStatus(402);

        // Topic practice: the answer comes straight back.
        $attempt = $this->as($this->student)->postJson("/api/v1/academy/practice/{$topic->id}/start")->assertCreated()
            ->assertJsonPath('data.questions.0.correct_option', null)->json('data.id');
        $q1 = $topic->questions()->first();
        $this->as($this->student)->postJson("/api/v1/academy/attempts/{$attempt}/answer", ['question_id' => $q1->id, 'chosen' => 0])->assertOk()
            ->assertJsonPath('data.is_correct', false)->assertJsonPath('data.correct_option', 1)
            ->assertJsonPath('data.explanation_html', "<p>2 + 3 = 5.</p>\n")->assertJsonPath('data.attempt.finished', false);
        $this->as($this->student)->getJson("/api/v1/academy/attempts/{$attempt}")
            ->assertJsonPath('data.questions.0.correct_option', 1)->assertJsonPath('data.questions.1.correct_option', null);

        // A timed paper hides the answers until it is handed in.
        app(Academy::class)->subscribe(Audience::Student, null, $this->student, $this->plan, 'manual', $this->nataye);
        $exam = $this->as($this->student)->postJson("/api/v1/academy/practice/{$paper->id}/start")->assertCreated()
            ->assertJsonPath('data.seconds_left', 1800)->assertJsonPath('data.questions.0.correct_option', null)->json('data.id');
        $this->as($this->student)->postJson("/api/v1/academy/attempts/{$exam}/answer", ['question_id' => $first->id, 'chosen' => 1])->assertNotFound();
        $this->as($this->student)->postJson("/api/v1/academy/attempts/{$exam}/submit", ['answers' => [$first->id => 1, $second->id => 0]])->assertOk()
            ->assertJsonPath('data.finished', true)->assertJsonPath('data.score', 1)->assertJsonPath('data.percent', 50)
            ->assertJsonPath('data.questions.1.chosen', 0)->assertJsonPath('data.questions.1.correct_option', 2)->assertJsonPath('data.questions.1.is_correct', false);
        $this->as($this->student)->getJson("/api/v1/academy/practice/{$paper->id}")->assertJsonPath('data.best_percent', 50)->assertJsonPath('data.attempts.0.percent', 50);

        $other = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->as($other)->getJson("/api/v1/academy/attempts/{$exam}")->assertNotFound();
        $this->assertSame(2, AcademyAttempt::count());
    }

    public function test_progress_and_mistakes(): void
    {
        $topic = $this->set(SetKind::Topic, true);
        [$first, $second] = $topic->questions()->get()->all();
        $attempt = $this->as($this->student)->postJson("/api/v1/academy/practice/{$topic->id}/start")->json('data.id');
        $this->as($this->student)->postJson("/api/v1/academy/attempts/{$attempt}/answer", ['question_id' => $first->id, 'chosen' => 3]);
        $this->as($this->student)->postJson("/api/v1/academy/attempts/{$attempt}/answer", ['question_id' => $second->id, 'chosen' => 2])
            ->assertJsonPath('data.attempt.finished', true);

        $this->as($this->student)->getJson('/api/v1/academy/progress')->assertOk()
            ->assertJsonPath('data.mistakes', 1)->assertJsonPath('data.subjects.0.average', 50)->assertJsonPath('data.work_on.0.best', 50);
        $this->as($this->parent)->getJson('/api/v1/academy/progress')->assertOk()
            ->assertJsonPath('data.student.name', 'Abel Student')->assertJsonPath('data.mistakes', null)->assertJsonPath('data.recent.0.attempt_id', null);
        $this->as($this->parent)->getJson('/api/v1/academy/progress?child=999999')->assertNotFound();

        $this->as($this->student)->getJson('/api/v1/academy/mistakes')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $first->id)->assertJsonPath('data.0.last_chosen', 3)->assertJsonPath('data.0.correct_option', null);
        $this->as($this->student)->postJson("/api/v1/academy/mistakes/{$second->id}", ['chosen' => 2])->assertNotFound();
        $this->as($this->student)->postJson("/api/v1/academy/mistakes/{$first->id}", ['chosen' => 0])->assertOk()->assertJsonPath('data.cleared', false);
        $this->as($this->student)->postJson("/api/v1/academy/mistakes/{$first->id}", ['chosen' => 1])->assertOk()->assertJsonPath('data.cleared', true);
        $this->as($this->student)->getJson('/api/v1/academy/mistakes')->assertJsonPath('meta.total', 0);
    }
}
