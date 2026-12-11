<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\Lesson;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Publish or unpublish a lesson. The first time a lesson becomes visible to
 * students (its module and course are published too), enrolled students
 * with an account are notified.
 */
class PublishLesson
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(Lesson $lesson, bool $publish): Lesson
    {
        $firstPublish = $publish && $lesson->published_at === null;

        $lesson->update([
            'is_published' => $publish,
            'published_at' => $lesson->published_at ?? ($publish ? now() : null),
        ]);

        $lesson->loadMissing('module.course');

        if ($firstPublish && $lesson->module->is_published && $lesson->module->course->isPublished()) {
            $this->notifyStudents($lesson);
        }

        return $lesson;
    }

    private function notifyStudents(Lesson $lesson): void
    {
        $course = $lesson->module->course;

        $userIds = Student::whereNotNull('user_id')
            ->whereIn('id', CourseEnrollment::where('status', CourseEnrollment::ACTIVE)
                ->whereHas('courseSection', fn (Builder $q) => $q->where('course_id', $course->id))
                ->select('student_id'))
            ->pluck('user_id');

        $school = $this->currentSchool->require();

        Notification::send(User::whereIn('id', $userIds)->get(), new SchoolNotification(
            $school->id,
            $school->name,
            SchoolNotification::KIND_LESSON,
            "New lesson: {$lesson->title}",
            "A new lesson was published in {$course->title}.",
            route('learn.lessons.show', $lesson),
        ));
    }
}
