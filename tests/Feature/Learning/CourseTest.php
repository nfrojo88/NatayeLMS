<?php

namespace Tests\Feature\Learning;

use App\Domains\Academics\Actions\MoveToSection;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\CourseModule;
use App\Domains\Learning\Models\LearningResource;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Tenancy\Models\School;
use App\Http\Controllers\School\Learning\ResourceController;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private User $teacher;

    private Section $section;

    private ClassOffering $offering;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');

        $this->school = School::factory()->create();
        $this->teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $year = $this->currentYear($this->school);
        $this->section = $this->section($this->school, $year);
        $this->offering = $this->offering($this->school, $this->section, $this->subject($this->school), $this->membershipOf($this->teacher, $this->school)->id);
    }

    private function createCourse(array $data = []): Course
    {
        $this->actingInSchool($this->teacher, $this->school)
            ->post("/classes/{$this->offering->id}/course", $data)
            ->assertSessionHasNoErrors();

        $this->inSchool($this->school);

        return Course::latest('id')->firstOrFail();
    }

    private function publishedLesson(Course $course): Lesson
    {
        $module = $course->modules()->create(['title' => 'Unit 1', 'sequence' => 1, 'is_published' => true]);

        return $module->lessons()->create(['title' => 'Counting', 'content_type' => 'text', 'content_body' => 'One, two', 'sequence' => 1]);
    }

    public function test_teacher_creates_a_course_for_a_class_and_students_are_enrolled(): void
    {
        $student = $this->enrolledStudent($this->school, $this->section);

        $course = $this->createCourse();

        $this->assertSame('Mathematics · Grade 1', $course->title);
        $this->assertSame($this->offering->subject_id, $course->subject_id);
        $this->assertSame(1, $course->sections()->count());
        $this->assertTrue(CourseEnrollment::where('student_id', $student->id)->where('status', 'active')->exists());

        // A second course for the same class is refused.
        $this->actingInSchool($this->teacher, $this->school)
            ->post("/classes/{$this->offering->id}/course", [])
            ->assertSessionHasErrors('course_id');
    }

    public function test_course_roster_follows_section_enrollments(): void
    {
        $course = $this->createCourse();
        $student = $this->enrolledStudent($this->school, $this->section);

        $this->assertTrue(CourseEnrollment::where('student_id', $student->id)->where('status', 'active')->exists());

        $other = $this->section($this->school, $this->section->academicYear, 1, 'B');
        app(MoveToSection::class)->handle(Enrollment::where('student_id', $student->id)->sole(), $other);

        $this->assertSame('dropped', CourseEnrollment::where('student_id', $student->id)->sole()->status);
        $this->assertSame(1, $course->sections()->count());
    }

    public function test_sections_of_a_grade_can_share_a_course(): void
    {
        $course = $this->createCourse();
        $sectionB = $this->section($this->school, $this->section->academicYear, 1, 'B');
        $offeringB = $this->offering($this->school, $sectionB, $this->offering->subject, $this->membershipOf($this->teacher, $this->school)->id);

        $this->actingInSchool($this->teacher, $this->school)
            ->post("/classes/{$offeringB->id}/course", ['course_id' => $course->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $course->sections()->count());
        $this->assertSame(1, Course::count());
    }

    public function test_teacher_builds_modules_and_lessons(): void
    {
        $course = $this->createCourse();

        $this->actingInSchool($this->teacher, $this->school)
            ->post("/courses/{$course->id}/modules", ['title' => 'Numbers'])->assertSessionHasNoErrors();
        $module = CourseModule::sole();

        $this->actingInSchool($this->teacher, $this->school)->post("/modules/{$module->id}/lessons", [
            'title' => 'Counting to ten', 'content_type' => 'text', 'content_body' => "# Count\n\n<script>alert(1)</script>One",
        ])->assertRedirect();

        $lesson = Lesson::sole();
        $this->assertFalse($lesson->is_published);
        $this->assertStringNotContainsString('<script>', (string) $lesson->bodyHtml());

        $this->actingInSchool($this->teacher, $this->school)->post("/modules/{$module->id}/lessons", [
            'title' => 'Bad link', 'content_type' => 'link', 'external_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('external_url');

        $this->actingInSchool($this->teacher, $this->school)->get("/courses/{$course->id}")
            ->assertOk()->assertSee('Counting to ten');
    }

    public function test_first_publish_of_a_visible_lesson_notifies_enrolled_students(): void
    {
        $studentUser = User::factory()->create();
        $this->enrolledStudent($this->school, $this->section, $studentUser);
        $course = $this->createCourse();
        $lesson = $this->publishedLesson($course);

        // Course still a draft: publishing the lesson does not notify.
        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson->id}/publish", ['publish' => 1]);
        Notification::assertNothingSent();

        $lesson2 = $lesson->module->lessons()->create(['title' => 'Adding', 'content_type' => 'text', 'sequence' => 2]);
        $course->update(['status' => 'published']);

        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson2->id}/publish", ['publish' => 1]);
        Notification::assertSentTo($studentUser, SchoolNotification::class, fn ($n) => $n->title === 'New lesson: Adding' && $n->schoolId === $this->school->id);

        // Unpublish and publish again: no second notification.
        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson2->id}/publish", ['publish' => 0]);
        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson2->id}/publish", ['publish' => 1]);
        Notification::assertSentToTimes($studentUser, SchoolNotification::class, 1);
    }

    public function test_files_are_private_and_downloaded_through_a_signed_link(): void
    {
        $course = $this->createCourse();
        $lesson = $this->publishedLesson($course);

        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson->id}/resources", [
            'file' => UploadedFile::fake()->create('worksheet.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $resource = LearningResource::sole();
        $this->assertStringStartsWith("schools/{$this->school->id}/resources/", $resource->storage_key);
        Storage::disk('local')->assertExists($resource->storage_key);

        $this->actingInSchool($this->teacher, $this->school)->post("/lessons/{$lesson->id}/resources", [
            'file' => UploadedFile::fake()->create('script.php', 1, 'text/x-php'),
        ])->assertSessionHasErrors('file');

        // Unsigned link is refused; signed link works for the teacher.
        $this->actingInSchool($this->teacher, $this->school)->get("/resources/{$resource->id}/download")->assertForbidden();
        $this->actingInSchool($this->teacher, $this->school)->get(ResourceController::url($resource))->assertOk()->assertDownload('worksheet.pdf');

        // Another teacher or a student of another class may not download it.
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($other, $this->school)->get(ResourceController::url($resource))->assertForbidden();

        // Removing it from the only lesson deletes the file.
        $this->actingInSchool($this->teacher, $this->school)->delete("/lessons/{$lesson->id}/resources/{$resource->id}");
        Storage::disk('local')->assertMissing($resource->storage_key);
        $this->assertSame(0, LearningResource::count());
    }

    public function test_teachers_manage_only_their_courses(): void
    {
        $course = $this->createCourse();
        $other = $this->memberOf($this->school, SystemRoles::TEACHER);
        $director = $this->memberOf($this->school, SystemRoles::ACADEMIC_DIRECTOR);

        $this->actingInSchool($other, $this->school)->get("/courses/{$course->id}")->assertForbidden();
        $this->actingInSchool($other, $this->school)->post("/courses/{$course->id}/modules", ['title' => 'X'])->assertForbidden();
        $this->actingInSchool($other, $this->school)->post("/classes/{$this->offering->id}/course", [])->assertForbidden();
        $this->actingInSchool($other, $this->school)->get('/courses')->assertOk()->assertDontSee($course->title);

        $this->actingInSchool($director, $this->school)->get("/courses/{$course->id}")->assertOk();

        $registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->actingInSchool($registrar, $this->school)->get('/courses')->assertForbidden();
    }
}
