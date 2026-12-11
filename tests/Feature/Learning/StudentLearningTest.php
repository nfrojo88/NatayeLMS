<?php

namespace Tests\Feature\Learning;

use App\Domains\Access\SystemRoles;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Enums\LessonProgressStatus;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class StudentLearningTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $user;

    private Student $student;

    private Course $course;

    /** @var array<string, Lesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $year = $this->currentYear($this->school);
        $section = $this->section($this->school, $year);
        $offering = $this->offering($this->school, $section, $this->subject($this->school));

        $this->user = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $section, $this->user);

        app(CurrentSchool::class)->run($this->school, function () use ($offering) {
            $this->course = app(CreateCourseForOffering::class)->handle($offering)->course;
            $this->course->update(['status' => 'published']);
            $unit = $this->course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);
            $hidden = $this->course->modules()->create(['title' => 'Unit 2', 'sequence' => 2, 'is_published' => false]);
            $this->lessons = [
                'first' => $unit->lessons()->create(['title' => 'First lesson', 'sequence' => 1, 'is_published' => true, 'published_at' => now(), 'content_body' => '**Welcome**']),
                'second' => $unit->lessons()->create(['title' => 'Second lesson', 'sequence' => 2, 'is_published' => true, 'published_at' => now()]),
                'draft' => $unit->lessons()->create(['title' => 'Draft lesson', 'sequence' => 3, 'is_published' => false]),
                'hiddenModule' => $hidden->lessons()->create(['title' => 'Hidden module lesson', 'sequence' => 1, 'is_published' => true]),
            ];
        });
    }

    public function test_student_sees_only_published_content(): void
    {
        $this->actingInSchool($this->user, $this->school)->get('/learn')
            ->assertOk()->assertSee($this->course->title)->assertSee('0 of 2 lessons completed');

        $this->actingInSchool($this->user, $this->school)->get("/learn/courses/{$this->course->id}")
            ->assertOk()->assertSee('First lesson')->assertSee('Second lesson')
            ->assertDontSee('Draft lesson')->assertDontSee('Hidden module lesson');

        $this->actingInSchool($this->user, $this->school)->get("/learn/lessons/{$this->lessons['draft']->id}")->assertNotFound();
        $this->actingInSchool($this->user, $this->school)->get("/learn/lessons/{$this->lessons['hiddenModule']->id}")->assertNotFound();
    }

    public function test_draft_course_is_hidden(): void
    {
        $this->inSchool($this->school);
        $this->course->update(['status' => 'draft']);

        $this->actingInSchool($this->user, $this->school)->get('/learn')->assertOk()->assertDontSee($this->course->title);
        $this->actingInSchool($this->user, $this->school)->get("/learn/courses/{$this->course->id}")->assertNotFound();
    }

    public function test_opening_and_completing_lessons_records_progress_and_resumes(): void
    {
        $this->actingInSchool($this->user, $this->school)->get("/learn/lessons/{$this->lessons['first']->id}")
            ->assertOk()->assertSee('<strong>Welcome</strong>', false);

        $this->inSchool($this->school);
        $progress = LessonProgress::sole();
        $this->assertSame(LessonProgressStatus::InProgress, $progress->status);
        $this->assertNotNull($progress->started_at);

        $this->actingInSchool($this->user, $this->school)->post("/learn/lessons/{$this->lessons['first']->id}/complete")
            ->assertRedirect("/learn/lessons/{$this->lessons['second']->id}");

        $this->assertSame(LessonProgressStatus::Completed, $progress->refresh()->status);
        $this->assertSame(100, $progress->progress_percent);

        $this->actingInSchool($this->user, $this->school)->get('/learn')
            ->assertSee('1 of 2 lessons completed')->assertSee('Continue: Second lesson');

        $this->actingInSchool($this->user, $this->school)->get('/dashboard')->assertOk()->assertSee($this->course->title);
    }

    public function test_students_of_other_classes_and_staff_cannot_use_the_student_area(): void
    {
        $otherUser = User::factory()->create();
        $this->inSchool($this->school);
        $otherSection = $this->section($this->school, $this->student->activeEnrollment->academicYear, 1, 'B');
        $this->enrolledStudent($this->school, $otherSection, $otherUser);

        $this->actingInSchool($otherUser, $this->school)->get("/learn/courses/{$this->course->id}")->assertNotFound();
        $this->actingInSchool($otherUser, $this->school)->get("/learn/lessons/{$this->lessons['first']->id}")->assertNotFound();

        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->get('/learn')->assertForbidden();
    }

    public function test_another_schools_course_is_not_found(): void
    {
        $otherSchool = School::factory()->create();
        $otherUser = User::factory()->create();
        $this->memberOf($otherSchool, SystemRoles::STUDENT, $otherUser);

        $this->actingInSchool($otherUser, $otherSchool)->get("/learn/courses/{$this->course->id}")->assertNotFound();
    }
}
