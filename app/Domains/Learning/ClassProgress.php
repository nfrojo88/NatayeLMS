<?php

namespace App\Domains\Learning;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\Enums\LessonProgressStatus;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Learn\LearnController;
use Illuminate\Support\Collection;

/**
 * How far each student of a class has got with the class's online course
 * (Decision #91): which published lessons they opened or finished.
 */
class ClassProgress
{
    /**
     * @return array{
     *     course: ?Course,
     *     lessons: Collection<int, Lesson>,
     *     students: Collection<int, Student>,
     *     cells: Collection<string, LessonProgress>,
     *     rows: Collection<int, array{student: Student, completed: int, started: int, percent: int, last: ?\DateTimeInterface}>,
     *     perLesson: Collection<int, int>,
     * }
     */
    public function forOffering(ClassOffering $offering): array
    {
        $section = $offering->courseSection;
        $course = $section?->course;

        if ($section === null || $course === null) {
            return ['course' => null, 'lessons' => collect(), 'students' => collect(), 'cells' => collect(), 'rows' => collect(), 'perLesson' => collect()];
        }

        $lessons = $course->isPublished() ? LearnController::visibleLessons($course) : collect();
        $students = Student::whereIn('id', CourseEnrollment::where('course_section_id', $section->id)
            ->where('status', CourseEnrollment::ACTIVE)
            ->pluck('student_id'))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        $cells = LessonProgress::whereIn('lesson_id', $lessons->pluck('id'))
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (LessonProgress $p) => $p->student_id.'-'.$p->lesson_id);

        $rows = $students->map(function (Student $student) use ($cells, $lessons) {
            $mine = $cells->filter(fn (LessonProgress $p) => $p->student_id === $student->id);
            $completed = $mine->filter->isCompleted()->count();

            return [
                'student' => $student,
                'completed' => $completed,
                'started' => $mine->where('status', LessonProgressStatus::InProgress)->count(),
                'percent' => $lessons->isEmpty() ? 0 : (int) floor($completed * 100 / $lessons->count()),
                'last' => $mine->max('last_accessed_at'),
            ];
        });

        $perLesson = $lessons->mapWithKeys(fn (Lesson $lesson) => [
            $lesson->id => $cells->filter(fn (LessonProgress $p) => $p->lesson_id === $lesson->id && $p->isCompleted())->count(),
        ]);

        return compact('course', 'lessons', 'students', 'cells', 'rows', 'perLesson');
    }
}
