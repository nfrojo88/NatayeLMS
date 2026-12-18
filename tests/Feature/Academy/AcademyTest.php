<?php

namespace Tests\Feature\Academy;

use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\RequestStatus;
use App\Domains\Academy\Models\AcademyAccessCode;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class AcademyTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $nataye;

    private User $student;

    private User $parent;

    private User $teacher;

    private User $schoolAdmin;

    private AcademyPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->nataye = User::factory()->create();
        $this->nataye->forceFill(['is_platform_admin' => true])->save();
        $this->schoolAdmin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->student = User::factory()->create(['name' => 'Abel Student']);
        $this->parent = $this->memberOf($this->school, SystemRoles::PARENT);

        $year = $this->currentYear($this->school);
        $student = $this->enrolledStudent($this->school, $this->section($this->school, $year), $this->student);
        app(CurrentSchool::class)->run($this->school, function () use ($student) {
            $link = app(LinkGuardian::class)->handle($student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now()]);
        });

        $this->plan = AcademyPlan::create(['name' => 'Student · 3 months', 'audience' => Audience::Student, 'months' => 3, 'price_birr' => 450]);
    }

    private function course(bool $free = false): AcademyCourse
    {
        $course = AcademyCourse::create(['title' => 'Grade 12 Mathematics', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'is_free' => $free, 'is_published' => true]);
        $course->lessons()->create(['title' => 'How the exam works', 'body' => '65 questions.', 'sequence' => 1, 'is_free' => true]);
        $course->lessons()->create(['title' => 'Logarithms', 'body' => 'log(ab) = log a + log b', 'sequence' => 2]);

        return $course;
    }

    public function test_nataye_admin_publishes_courses_with_video_lessons(): void
    {
        $this->actingInSchool($this->teacher, $this->school)->get('/platform/academy/courses')->assertForbidden();

        $this->actingAs($this->nataye)->post('/platform/academy/courses', [
            'title' => 'Grade 12 Biology', 'exam_level' => 'grade_12', 'subject' => 'Biology', 'language_code' => 'en',
        ])->assertRedirect();
        $course = AcademyCourse::sole();
        $this->assertFalse($course->is_published);

        $this->actingAs($this->nataye)->put("/platform/academy/courses/{$course->id}", [
            'title' => 'Grade 12 Biology', 'exam_level' => 'grade_12', 'subject' => 'Biology', 'language_code' => 'en', 'is_published' => '1',
        ])->assertSessionHasErrors('is_published');

        $this->actingAs($this->nataye)->post("/platform/academy/courses/{$course->id}/lessons", ['title' => 'Cells', 'video' => 'youtube', 'youtube_url' => 'not a link'])
            ->assertSessionHasErrors('youtube_url');
        $this->actingAs($this->nataye)->post("/platform/academy/courses/{$course->id}/lessons", [
            'title' => 'Cells', 'video' => 'youtube', 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'body' => '# The cell', 'is_free' => '1',
        ])->assertSessionHasNoErrors();
        $lesson = AcademyLesson::sole();
        $this->assertSame(['dQw4w9WgXcQ', true, 1], [$lesson->provider_video_id, $lesson->is_free, $lesson->sequence]);

        $this->actingAs($this->nataye)->put("/platform/academy/courses/{$course->id}", [
            'title' => 'Grade 12 Biology', 'exam_level' => 'grade_12', 'subject' => 'Biology', 'language_code' => 'en', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($course->refresh()->is_published);

        // Students in any school see it, and the free lesson plays.
        $this->actingInSchool($this->student, $this->school)->get('/academy')->assertOk()->assertSee('Grade 12 Biology')->assertSee('Subscribe');
        $this->actingInSchool($this->student, $this->school)->get("/academy/lessons/{$lesson->id}")->assertOk()->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_locked_lessons_open_with_an_access_code(): void
    {
        $course = $this->course();
        [$sample, $locked] = $course->lessons()->get()->all();

        $this->actingInSchool($this->student, $this->school)->get("/academy/lessons/{$sample->id}")->assertOk()->assertSee('65 questions.');
        $this->actingInSchool($this->student, $this->school)->get("/academy/lessons/{$locked->id}")->assertRedirect('/academy/subscribe');
        $this->actingInSchool($this->student, $this->school)->post("/academy/lessons/{$locked->id}/done")->assertForbidden();

        // Nataye makes codes; the student uses one (spaces and lower case are fine).
        $this->actingAs($this->nataye)->post('/platform/academy/codes', ['academy_plan_id' => $this->plan->id, 'count' => 3, 'batch' => 'Bole agent'])
            ->assertRedirect('/platform/academy/codes/print?batch=Bole%20agent');
        $this->actingAs($this->nataye)->get('/platform/academy/codes/print?batch=Bole%20agent')->assertOk()->assertSee('NAT-');
        [$first, $second] = AcademyAccessCode::orderBy('id')->get()->all();

        $this->actingInSchool($this->student, $this->school)->post('/academy/redeem', ['code' => 'NAT-0000-0000'])->assertSessionHasErrors('code');
        $this->actingInSchool($this->student, $this->school)->post('/academy/redeem', ['code' => strtolower(str_replace('-', ' ', $first->code))])
            ->assertSessionHas('status', 'Code accepted. Nataye Academy is open for Abel Student until Mar 9, 2027.');
        $this->actingInSchool($this->student, $this->school)->post('/academy/redeem', ['code' => $first->code])->assertSessionHasErrors(['code' => 'That code has already been used.']);

        $this->actingInSchool($this->student, $this->school)->get("/academy/lessons/{$locked->id}")->assertOk()->assertSee('log(ab)');
        $this->actingInSchool($this->student, $this->school)->post("/academy/lessons/{$sample->id}/done")->assertRedirect("/academy/lessons/{$locked->id}");
        $this->actingInSchool($this->student, $this->school)->get("/academy/courses/{$course->id}")->assertSee('1 of 2 lessons completed');

        // A parent's code for the child starts when the child's current time ends; the parent can look too.
        $this->actingInSchool($this->parent, $this->school)->post('/academy/redeem', ['code' => $second->code])->assertSessionHasErrors('student_user_id');
        $this->actingInSchool($this->parent, $this->school)->post('/academy/redeem', ['code' => $second->code, 'student_user_id' => $this->student->id])->assertSessionHasNoErrors();
        $later = AcademySubscription::orderByDesc('id')->first();
        $this->assertSame(['2027-03-10', '2027-06-09'], [$later->starts_on->toDateString(), $later->ends_on->toDateString()]);
        $this->actingInSchool($this->parent, $this->school)->get("/academy/lessons/{$locked->id}")->assertOk();

        // Teachers are not covered by a student's subscription.
        $this->actingInSchool($this->teacher, $this->school)->get("/academy/lessons/{$locked->id}")->assertRedirect('/academy/subscribe');
        $this->actingInSchool($this->teacher, $this->school)->post('/academy/redeem', ['code' => 'X'])->assertForbidden();
    }

    public function test_school_subscription_from_a_payment_request(): void
    {
        Notification::fake();
        $course = $this->course();
        $locked = $course->lessons()->where('is_free', false)->sole();
        $schoolPlan = AcademyPlan::create(['name' => 'School · 1 year', 'audience' => Audience::School, 'months' => 12, 'price_birr' => 25000]);

        $this->actingInSchool($this->student, $this->school)->post('/academy/requests', ['academy_plan_id' => $schoolPlan->id, 'phone' => '+251911222333'])->assertForbidden();
        $this->actingInSchool($this->schoolAdmin, $this->school)->get('/academy/subscribe')->assertOk()->assertSee('School · 1 year')->assertSee('25,000 Birr')->assertDontSee('Student · 3 months');
        $this->actingInSchool($this->schoolAdmin, $this->school)->post('/academy/requests', [
            'academy_plan_id' => $schoolPlan->id, 'phone' => '+251911222333', 'payment_reference' => 'TB8K2QX91',
        ])->assertSessionHasNoErrors();
        $request = AcademySubscriptionRequest::sole();

        $this->actingInSchool($this->schoolAdmin, $this->school)->post("/platform/academy/requests/{$request->id}/activate")->assertForbidden();
        $this->actingAs($this->nataye)->get('/platform/academy/subscriptions')->assertOk()->assertSee('TB8K2QX91');
        $this->actingAs($this->nataye)->post("/platform/academy/requests/{$request->id}/decline")->assertSessionHasErrors('decision_note');
        $this->actingAs($this->nataye)->post("/platform/academy/requests/{$request->id}/activate")->assertSessionHasNoErrors();

        $this->assertSame(RequestStatus::Activated, $request->refresh()->status);
        $subscription = AcademySubscription::sole();
        $this->assertSame([$this->school->id, '2026-12-10', '2027-12-09'], [$subscription->school_id, $subscription->starts_on->toDateString(), $subscription->ends_on->toDateString()]);
        Notification::assertSentTo($this->schoolAdmin, SchoolNotification::class, fn (SchoolNotification $n) => $n->kind === SchoolNotification::KIND_ACADEMY);

        // Everyone in the school is covered; nobody in another school is.
        foreach ([$this->teacher, $this->student, $this->parent] as $user) {
            $this->actingInSchool($user, $this->school)->get("/academy/lessons/{$locked->id}")->assertOk();
        }
        $other = School::factory()->create();
        $outsider = $this->memberOf($other, SystemRoles::TEACHER);
        $this->actingInSchool($outsider, $other)->get("/academy/lessons/{$locked->id}")->assertRedirect('/academy/subscribe');

        // Cancelling stops access at once.
        $this->actingAs($this->nataye)->post("/platform/academy/subscriptions/{$subscription->id}/cancel");
        $this->actingInSchool($this->teacher, $this->school)->get("/academy/lessons/{$locked->id}")->assertRedirect('/academy/subscribe');
    }

    public function test_free_courses_and_drafts(): void
    {
        $free = $this->course(true);
        $locked = $free->lessons()->where('is_free', false)->sole();
        $draft = AcademyCourse::create(['title' => 'Physics draft', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Physics']);

        $this->actingInSchool($this->teacher, $this->school)->get("/academy/lessons/{$locked->id}")->assertOk();
        $this->actingInSchool($this->teacher, $this->school)->get('/academy')->assertDontSee('Physics draft');
        $this->actingInSchool($this->teacher, $this->school)->get("/academy/courses/{$draft->id}")->assertNotFound();
        $this->actingInSchool($this->teacher, $this->school)->get('/academy?level=grade_6')->assertSee('No courses here yet');
    }
}
