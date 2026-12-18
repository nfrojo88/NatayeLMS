<?php

namespace Tests\Feature\Academy;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyExamDate;
use App\Domains\Academy\Models\AcademyLessonProgress;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademyStudyPlan;
use App\Domains\Academy\Practice;
use App\Domains\Academy\StudyPlan;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\TestCase;

class StudyPlanTest extends TestCase
{
    private School $school;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        // Thursday 10 December 2026, 10:00 in Addis Ababa.
        $this->travelTo('2026-12-10 07:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->student = $this->memberOf($this->school, SystemRoles::STUDENT);
    }

    public function test_nataye_sets_exam_dates(): void
    {
        $nataye = User::factory()->create();
        $nataye->forceFill(['is_platform_admin' => true])->save();

        $this->actingInSchool($this->student, $this->school)->put('/platform/academy/exam-dates', [])->assertForbidden();
        $this->actingAs($nataye)->put('/platform/academy/exam-dates', ['dates' => ['grade_12' => ['exam_on' => '5 July'], 'grade_8' => ['exam_on' => '2027-06-20']]])
            ->assertSessionHasErrors('dates.grade_12.exam_on');
        $this->actingAs($nataye)->put('/platform/academy/exam-dates', ['dates' => [
            'grade_12' => ['exam_on' => '2027-07-05', 'label' => 'Ministry of Education timetable'],
            'grade_8' => ['exam_on' => '2027-06-20'],
        ]])->assertRedirect('/platform/academy');
        $this->assertSame(['grade_12' => '2027-07-05', 'grade_8' => '2027-06-20'], AcademyExamDate::all()->mapWithKeys(fn ($d) => [$d->exam_level->value => $d->exam_on->toDateString()])->sortKeys()->all());
        $this->actingAs($nataye)->get('/platform/academy')->assertSee('Ministry of Education timetable')->assertSee('2027-06-20');

        // An empty date takes one away.
        $this->actingAs($nataye)->put('/platform/academy/exam-dates', ['dates' => ['grade_12' => ['exam_on' => '2027-07-05']]]);
        $this->assertSame(['grade_12'], AcademyExamDate::pluck('exam_level')->map->value->all());
    }

    public function test_student_makes_a_plan_and_counts_down(): void
    {
        AcademyExamDate::create(['exam_level' => ExamLevel::Grade12, 'exam_on' => '2027-07-05']);

        $this->actingInSchool($this->student, $this->school)->get('/academy')->assertOk()->assertSee('Make a study plan');
        $this->actingInSchool($this->student, $this->school)->post('/academy/plan', ['exam_level' => 'grade_12', 'weekly_goal' => 0])->assertSessionHasErrors('weekly_goal');
        $this->actingInSchool($this->student, $this->school)->post('/academy/plan', ['exam_level' => 'grade_12', 'weekly_goal' => 4])->assertRedirect('/academy');
        $this->actingInSchool($this->student, $this->school)->get('/academy')->assertSee('207 days')->assertSeeText('0 / 4')->assertSee('Grade 12 national exam');
        $this->actingInSchool($this->student, $this->school)->get('/dashboard')->assertOk()->assertSee('My study plan')->assertSee('207 days');

        // Changing the plan keeps one row; Grade 8 has no date yet.
        $this->actingInSchool($this->student, $this->school)->post('/academy/plan', ['exam_level' => 'grade_8', 'weekly_goal' => 6]);
        $this->assertSame(1, AcademyStudyPlan::count());
        $this->actingInSchool($this->student, $this->school)->get('/academy')->assertSee('Date not announced yet');

        // Plans are for students.
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->post('/academy/plan', ['exam_level' => 'grade_12', 'weekly_goal' => 4])->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->get('/academy')->assertOk()->assertDontSee('Make a study plan');
        $this->actingInSchool($teacher, $this->school)->get('/dashboard')->assertOk()->assertDontSee('My study plan');
    }

    public function test_week_and_streak_follow_addis_ababa_days(): void
    {
        $plan = app(StudyPlan::class);
        $plan->save($this->student, ExamLevel::Grade12, 5);
        $course = AcademyCourse::create(['title' => 'Maths', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'is_free' => true, 'is_published' => true]);
        $lessons = collect(range(1, 4))->map(fn ($i) => $course->lessons()->create(['title' => "Lesson {$i}", 'sequence' => $i]));

        // Saturday of last week; Tuesday; and 22:30 UTC on Wednesday, which is already Thursday in Addis Ababa.
        AcademyLessonProgress::create(['academy_lesson_id' => $lessons[0]->id, 'user_id' => $this->student->id, 'completed_at' => '2026-12-05 09:00:00']);
        AcademyLessonProgress::create(['academy_lesson_id' => $lessons[1]->id, 'user_id' => $this->student->id, 'completed_at' => '2026-12-08 09:00:00']);
        AcademyLessonProgress::create(['academy_lesson_id' => $lessons[2]->id, 'user_id' => $this->student->id, 'completed_at' => '2026-12-09 22:30:00']);

        $summary = $plan->summary($this->student, $this->school);
        $this->assertSame([2, 1, true], [$summary['weekDone'], $summary['streak'], $summary['studiedToday']]);
        $this->assertSame('Lesson 4', $summary['nextLesson']->title);

        // A practice set handed in on Wednesday joins the days up.
        $set = AcademyQuestionSet::create(['kind' => SetKind::Topic, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Numbers', 'is_free' => true, 'is_published' => true]);
        $set->questions()->create(['sequence' => 1, 'body' => '1 + 1?', 'options' => ['1', '2'], 'correct_option' => 1]);
        AcademyAttempt::create(['academy_question_set_id' => $set->id, 'user_id' => $this->student->id, 'started_at' => '2026-12-09 08:00:00', 'submitted_at' => '2026-12-09 08:05:00', 'score' => 1, 'total' => 1]);
        $summary = $plan->summary($this->student, $this->school);
        $this->assertSame([3, 3], [$summary['weekDone'], $summary['streak']]);
        $this->assertNull($summary['nextSet'], 'Every set tried and passed');

        // Yesterday's streak still counts before today's study; a missed day ends it.
        $this->travelTo('2026-12-11 05:00:00');
        $this->assertSame([3, false], [$plan->summary($this->student, $this->school)['streak'], $plan->summary($this->student, $this->school)['studiedToday']]);
        $this->travelTo('2026-12-12 05:00:00');
        $this->assertSame(0, $plan->summary($this->student, $this->school)['streak']);
        // A new week starts on Monday.
        $this->travelTo('2026-12-14 05:00:00');
        $this->assertSame(0, $plan->summary($this->student, $this->school)['weekDone']);
    }

    public function test_suggestions_respect_the_subscription(): void
    {
        $plan = app(StudyPlan::class);
        $plan->save($this->student, ExamLevel::Grade12, 5);
        $course = AcademyCourse::create(['title' => 'Maths', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'is_published' => true]);
        $sample = $course->lessons()->create(['title' => 'Sample', 'sequence' => 1, 'is_free' => true]);
        $course->lessons()->create(['title' => 'Paid', 'sequence' => 2]);
        AcademyCourse::create(['title' => 'Grade 8 science', 'exam_level' => ExamLevel::Grade8, 'subject' => 'Science', 'is_free' => true, 'is_published' => true])
            ->lessons()->create(['title' => 'Other exam', 'sequence' => 1]);

        $paid = AcademyQuestionSet::create(['kind' => SetKind::Topic, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Algebra', 'is_published' => true]);
        $paid->questions()->create(['sequence' => 1, 'body' => 'x?', 'options' => ['a', 'b'], 'correct_option' => 0]);
        $free = AcademyQuestionSet::create(['kind' => SetKind::Mock, 'exam_level' => ExamLevel::Grade12, 'subject' => 'Mathematics', 'title' => 'Free mock', 'duration_minutes' => 10, 'is_free' => true, 'is_published' => true]);
        $free->questions()->createMany([
            ['sequence' => 1, 'body' => 'y?', 'options' => ['a', 'b'], 'correct_option' => 0],
            ['sequence' => 2, 'body' => 'z?', 'options' => ['a', 'b'], 'correct_option' => 0],
        ]);

        $summary = $plan->summary($this->student, $this->school);
        $this->assertSame(['Sample', 'Free mock'], [$summary['nextLesson']->title, $summary['nextSet']->title]);

        AcademyLessonProgress::create(['academy_lesson_id' => $sample->id, 'user_id' => $this->student->id, 'completed_at' => now()]);
        $practice = app(Practice::class);
        $practice->submit($practice->start($free, $this->student), [$free->questions()->first()->id => 0]);
        $summary = $plan->summary($this->student, $this->school);
        $this->assertNull($summary['nextLesson'], 'The paid lesson is locked');
        $this->assertSame('Free mock', $summary['nextSet']->title, '50% is under the line, so it comes back');

        $this->actingInSchool($this->student, $this->school)->get('/academy')->assertSee('Practise next')->assertDontSee('Next lesson');
    }

    public function test_plan_over_the_api(): void
    {
        AcademyExamDate::create(['exam_level' => ExamLevel::Grade6, 'exam_on' => '2026-12-20', 'label' => 'Regional timetable']);
        $token = $this->student->createToken('phone')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/academy/plan')->assertOk()->assertJsonPath('data', null);
        $this->withToken($token)->putJson('/api/v1/academy/plan', ['exam_level' => 'grade_6', 'weekly_goal' => 31])->assertUnprocessable();
        $this->withToken($token)->putJson('/api/v1/academy/plan', ['exam_level' => 'grade_6', 'weekly_goal' => 3])->assertOk()
            ->assertJsonPath('data.days_left', 10)->assertJsonPath('data.exam_note', 'Regional timetable')
            ->assertJsonPath('data.weekly_goal', 3)->assertJsonPath('data.streak_days', 0)->assertJsonPath('data.next_lesson', null);

        // Made before the guards are reset: saving a membership writes an audit entry, which looks up the signed-in user.
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $teacherToken = $teacher->createToken('phone')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->withToken($teacherToken)->getJson('/api/v1/academy/plan')->assertForbidden();
    }
}
