<?php

namespace Tests\Feature\Academy;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Practice;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AcademyProgressTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $student;

    private User $parent;

    private StudentGuardian $link;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->student = User::factory()->create(['name' => 'Abel Student']);
        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);

        $student = $this->enrolledStudent($this->school, $this->section($this->school, $this->currentYear($this->school)), $this->student);
        $this->link = app(CurrentSchool::class)->run($this->school, function () use ($student) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now()]);

            return $link;
        });
    }

    private function set(SetKind $kind = SetKind::Topic, bool $free = true): AcademyQuestionSet
    {
        $set = AcademyQuestionSet::create(['kind' => $kind, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Maths '.$kind->value,
            'duration_minutes' => $kind->isTimed() ? 30 : null, 'is_free' => $free, 'is_published' => true]);
        $set->questions()->createMany([
            ['sequence' => 1, 'body' => 'What is 2 + 3?', 'options' => ['4', '5', '6', '7'], 'correct_option' => 1, 'explanation' => '2 + 3 = 5.'],
            ['sequence' => 2, 'body' => 'Which is prime?', 'options' => ['9', '15', '17', '21'], 'correct_option' => 2],
        ]);

        return $set;
    }

    public function test_wrong_answers_come_back_until_answered_right(): void
    {
        $set = $this->set();
        [$first, $second] = $set->questions()->get()->all();
        $practice = app(Practice::class);
        $attempt = $practice->start($set, $this->student);

        // Not listed while the attempt is still going.
        $practice->answer($attempt, $first, 0);
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')->assertOk()->assertSee('No mistakes to review');
        $this->actingInSchool($this->student, $this->school)->post("/academy/mistakes/{$first->id}", ['chosen' => 1])->assertNotFound();

        $practice->answer($attempt, $second, 2);
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')
            ->assertSee('What is 2 + 3?')->assertDontSee('Which is prime?')->assertSee('Last time you chose A.');
        $this->actingInSchool($this->student, $this->school)->post("/academy/mistakes/{$second->id}", ['chosen' => 2])->assertNotFound();

        // Wrong again: it stays, with the right answer shown.
        $this->actingInSchool($this->student, $this->school)->post("/academy/mistakes/{$first->id}", ['chosen' => 3])->assertRedirect('/academy/mistakes');
        $this->actingInSchool($this->student, $this->school)->withSession(['checked' => ['id' => $first->id, 'correct' => false, 'chosen' => 3]])
            ->get('/academy/mistakes')->assertSee('Not quite. The right answer is B.')->assertSee('2 + 3 = 5.')->assertSee('Last time you chose D.');

        // Right this time: cleared.
        $this->actingInSchool($this->student, $this->school)->post("/academy/mistakes/{$first->id}", ['chosen' => 1])->assertSessionHas('checked', ['id' => $first->id, 'correct' => true, 'chosen' => 1]);
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')->assertSee('No mistakes to review');

        // Getting it wrong in a later attempt brings it back.
        $again = $practice->start($set, $this->student);
        $this->travel(1)->minutes();
        $practice->answer($again, $first, 2);
        $practice->answer($again, $second, 2);
        $this->actingInSchool($this->student, $this->school)->get('/academy/progress')->assertOk()->assertSee('My mistakes')->assertSee('50%');
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')->assertSee('What is 2 + 3?')->assertSee('Last time you chose C.');

        // Someone else has no mistakes.
        $other = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->actingInSchool($other, $this->school)->post("/academy/mistakes/{$first->id}", ['chosen' => 1])->assertNotFound();
    }

    public function test_paid_questions_lock_when_the_subscription_ends(): void
    {
        $paper = $this->set(SetKind::Mock, false);
        $plan = AcademyPlan::create(['name' => 'Student · 3 months', 'audience' => Audience::Student, 'months' => 3, 'price_birr' => 450]);
        $sub = AcademySubscription::create(['audience' => Audience::Student, 'user_id' => $this->student->id, 'academy_plan_id' => $plan->id,
            'starts_on' => '2026-12-01', 'ends_on' => '2027-02-28', 'source' => AcademySubscription::SOURCE_MANUAL]);
        $practice = app(Practice::class);
        $practice->submit($practice->start($paper, $this->student), []);

        $first = $paper->questions()->first();
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')->assertSee('2 questions to try again.')->assertSee('Last time you did not answer.');
        $sub->update(['cancelled_at' => now()]);
        $this->actingInSchool($this->student, $this->school)->get('/academy/mistakes')->assertSee('Subscribe to try this question again.');
        $this->actingInSchool($this->student, $this->school)->post("/academy/mistakes/{$first->id}", ['chosen' => 1])->assertRedirect('/academy/subscribe');
    }

    public function test_parents_see_their_childs_progress_when_allowed(): void
    {
        $set = $this->set();
        $practice = app(Practice::class);
        $attempt = $practice->start($set, $this->student);
        foreach ($set->questions()->get() as $question) {
            $practice->answer($attempt, $question, 0);
        }

        $this->actingInSchool($this->parent, $this->school)->get('/academy/progress')->assertOk()
            ->assertSee('Progress of Abel Student')->assertSee('Maths topic')->assertSee('0%')->assertDontSee('/academy/mistakes"', false);
        $this->actingInSchool($this->parent, $this->school)->get("/academy/progress?child={$this->student->id}")->assertOk();
        $stranger = $this->memberOf($this->school, SystemRoles::STUDENT);
        $this->actingInSchool($this->parent, $this->school)->get("/academy/progress?child={$stranger->id}")->assertNotFound();
        $this->actingInSchool($this->student, $this->school)->get("/academy/progress?child={$stranger->id}")->assertNotFound();
        $this->actingInSchool($this->student, $this->school)->get('/academy/progress')->assertOk()->assertSee('My progress')->assertSee('Work on these');

        // Without academic access the parent sees only their own (empty) page.
        $this->link->update(['can_view_academic' => false]);
        $this->actingInSchool($this->parent, $this->school)->get('/academy/progress')->assertOk()->assertSee('My progress')->assertDontSee('Maths topic');
        $this->actingInSchool($this->parent, $this->school)->get("/academy/progress?child={$this->student->id}")->assertNotFound();
    }

    public function test_nataye_overview_and_renewal_reminders(): void
    {
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $nataye = User::factory()->create();
        $nataye->forceFill(['is_platform_admin' => true])->save();
        $schoolPlan = AcademyPlan::create(['name' => 'School · 1 year', 'audience' => Audience::School, 'months' => 12, 'price_birr' => 25000]);
        $studentPlan = AcademyPlan::create(['name' => 'Student · 3 months', 'audience' => Audience::Student, 'months' => 3, 'price_birr' => 450]);

        AcademySubscription::create(['audience' => Audience::School, 'school_id' => $this->school->id, 'academy_plan_id' => $schoolPlan->id,
            'starts_on' => '2025-12-15', 'ends_on' => '2026-12-14', 'source' => AcademySubscription::SOURCE_MANUAL]);
        AcademySubscription::create(['audience' => Audience::Student, 'user_id' => $this->student->id, 'academy_plan_id' => $studentPlan->id,
            'starts_on' => '2026-09-17', 'ends_on' => '2026-12-16', 'source' => AcademySubscription::SOURCE_MANUAL]);
        $renewed = User::factory()->create();
        AcademySubscription::create(['audience' => Audience::Student, 'user_id' => $renewed->id, 'academy_plan_id' => $studentPlan->id,
            'starts_on' => '2026-09-17', 'ends_on' => '2026-12-16', 'source' => AcademySubscription::SOURCE_MANUAL]);
        AcademySubscription::create(['audience' => Audience::Student, 'user_id' => $renewed->id, 'academy_plan_id' => $studentPlan->id,
            'starts_on' => '2026-12-17', 'ends_on' => '2027-03-16', 'source' => AcademySubscription::SOURCE_CODE]);

        $set = $this->set();
        $practice = app(Practice::class);
        foreach ([$this->student, $admin, $renewed] as $user) {
            $attempt = $practice->start($set, $user);
            foreach ($set->questions()->get() as $question) {
                $practice->answer($attempt, $question, $question->sequence === 1 ? 0 : $question->correct_option);
            }
        }

        $this->actingInSchool($this->student, $this->school)->get('/platform/academy')->assertForbidden();
        $this->actingAs($nataye)->get('/platform/academy')->assertOk()
            ->assertSee('Academy overview')->assertSee('26,350 Birr')->assertDontSee('100% right')
            ->assertSee($this->school->name)->assertSee('Abel Student')->assertDontSee($renewed->name)
            ->assertSee('What is 2 + 3?')->assertSee('0% right')->assertSee('3 attempts');

        $this->artisan('nataye:academy-renewals')->expectsOutput('3 academy renewal reminders sent.')->assertSuccessful();
        foreach ([$admin, $this->student, $this->parent] as $user) {
            $this->assertSame(1, $user->notifications()->count(), $user->name);
        }
        $this->assertStringContainsString('ends on 16 Dec 2026', $this->parent->notifications()->first()->data['body']);
        $this->assertSame(0, $renewed->notifications()->count());

        $this->artisan('nataye:academy-renewals')->expectsOutput('0 academy renewal reminders sent.');
        $this->assertSame(4, AcademySubscription::whereNotNull('reminded_at')->count() + AcademySubscription::whereNull('reminded_at')->where('starts_on', '>', '2026-12-10')->count());
        $this->assertSame(3, AcademyAttempt::whereNotNull('submitted_at')->count());
    }
}
