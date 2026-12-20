<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Access\SystemRoles;
use App\Domains\Learning\Actions\RecordLessonProgress;
use App\Domains\Learning\LessonCheck;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\CourseModule;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonCheckResult;
use App\Domains\Learning\Models\LessonProgress;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The student's own learning area: enrolled courses, lessons and progress.
 */
class LearnController extends Controller
{
    public function index(CurrentSchool $currentSchool): View
    {
        $student = $this->student($currentSchool);

        return view('learn.index', [
            'student' => $student,
            'courses' => self::coursesWithProgress($student),
        ]);
    }

    public function course(Course $course, CurrentSchool $currentSchool): View
    {
        $student = $this->student($currentSchool);
        $this->ensureEnrolled($student, $course);

        $lessons = self::visibleLessons($course);

        return view('learn.course', [
            'course' => $course->load(['subject', 'grade']),
            'modules' => $lessons->groupBy('module_id')->map(fn (Collection $items) => [
                'module' => $items->first()->module,
                'lessons' => $items,
            ]),
            'progress' => $this->progressFor($student, $lessons),
            'next' => self::nextLesson($student, $lessons),
        ]);
    }

    public function lesson(Request $request, Lesson $lesson, CurrentSchool $currentSchool, RecordLessonProgress $record): View
    {
        $student = $this->student($currentSchool);
        $course = $lesson->module->course;
        $this->ensureEnrolled($student, $course);

        $lessons = self::visibleLessons($course);
        $position = $lessons->search(fn (Lesson $l) => $l->id === $lesson->id);
        abort_if($position === false, 404);

        $progress = $record->opened($lesson, $student);

        return view('learn.lesson', [
            'course' => $course,
            'lesson' => $lesson->load(['resources', 'video', 'questions']),
            'progress' => $progress,
            'check' => LessonCheckResult::where('lesson_id', $lesson->id)->where('student_id', $student->id)->first(),
            'retry' => $request->boolean('retry'),
            'videoProgress' => $lesson->video_id
                ? VideoWatchProgress::where('video_id', $lesson->video_id)->where('user_id', $student->user_id)->first()
                : null,
            'previous' => $lessons->get($position - 1),
            'next' => $lessons->get($position + 1),
            'position' => $position + 1,
            'total' => $lessons->count(),
        ]);
    }

    public function complete(Lesson $lesson, CurrentSchool $currentSchool, RecordLessonProgress $record): RedirectResponse
    {
        $student = $this->student($currentSchool);
        $course = $lesson->module->course;
        $this->ensureEnrolled($student, $course);

        $lessons = self::visibleLessons($course);
        $position = $lessons->search(fn (Lesson $l) => $l->id === $lesson->id);
        abort_if($position === false, 404);

        // A lesson with a check is completed by passing it (Decision #121).
        if ($lesson->questions()->exists()) {
            $result = LessonCheckResult::where('lesson_id', $lesson->id)->where('student_id', $student->id)->first();
            if (! LessonCheck::passed($result)) {
                return redirect()->to(route('learn.lessons.show', $lesson).'#check')
                    ->with('status', __('Pass the check at the end of the lesson to complete it.'));
            }
        }

        $record->completed($lesson, $student);
        $next = $lessons->get($position + 1);

        return $next !== null
            ? redirect()->route('learn.lessons.show', $next)->with('status', __('Lesson completed. On to the next one.'))
            : redirect()->route('learn.courses.show', $course)->with('status', __('Lesson completed. You have reached the end of this course.'));
    }

    /**
     * Answer the lesson's check: instant feedback, best score kept, a pass
     * completes the lesson.
     */
    public function check(Request $request, Lesson $lesson, CurrentSchool $currentSchool, LessonCheck $check): RedirectResponse
    {
        $student = $this->student($currentSchool);
        $course = $lesson->module->course;
        $this->ensureEnrolled($student, $course);
        abort_unless(self::visibleLessons($course)->contains('id', $lesson->id), 404);

        $request->validate(['answers' => ['required', 'array', 'max:'.LessonCheck::MAX_QUESTIONS]]);
        $result = $check->take($lesson, $student, (array) $request->input('answers'));

        $message = LessonCheck::passed($result) && $result->score * 100 >= LessonCheck::PASS_PERCENT * $result->total
            ? __('Well done: :score of :total correct. Lesson completed.', ['score' => $result->score, 'total' => $result->total])
            : __(':score of :total correct. Read the explanations, then try again.', ['score' => $result->score, 'total' => $result->total]);

        return redirect()->to(route('learn.lessons.show', $lesson).'#check')->with('status', $message);
    }

    /**
     * Published courses the student is enrolled in, with progress figures.
     *
     * @return Collection<int, array{course: Course, total: int, completed: int, percent: int, next: Lesson|null}>
     */
    public static function coursesWithProgress(Student $student): Collection
    {
        $courses = Course::where('status', 'published')
            ->whereHas('sections.enrollments', fn (Builder $q) => $q
                ->where('student_id', $student->id)
                ->where('status', CourseEnrollment::ACTIVE))
            ->with(['subject'])
            ->orderBy('title')
            ->get();

        return $courses->map(function (Course $course) use ($student) {
            $lessons = self::visibleLessons($course);
            $completed = LessonProgress::where('student_id', $student->id)
                ->whereIn('lesson_id', $lessons->pluck('id'))
                ->where('status', 'completed')
                ->count();

            return [
                'course' => $course,
                'total' => $lessons->count(),
                'completed' => $completed,
                'percent' => $lessons->isEmpty() ? 0 : (int) floor($completed * 100 / $lessons->count()),
                'next' => self::nextLesson($student, $lessons),
            ];
        });
    }

    /**
     * The course's lessons students can see, in course order.
     *
     * @return Collection<int, Lesson>
     */
    public static function visibleLessons(Course $course): Collection
    {
        return $course->modules()
            ->where('is_published', true)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)])
            ->get()
            ->flatMap(fn (CourseModule $module) => $module->lessons->each->setRelation('module', $module))
            ->values();
    }

    /**
     * Where to resume: the first lesson, in course order, not yet completed.
     *
     * @param  Collection<int, Lesson>  $lessons
     */
    public static function nextLesson(Student $student, Collection $lessons): ?Lesson
    {
        $progress = LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->get()
            ->keyBy('lesson_id');

        return $lessons->first(fn (Lesson $l) => ! ($progress->get($l->id)?->isCompleted() ?? false));
    }

    /**
     * @param  Collection<int, Lesson>  $lessons
     * @return Collection<int, LessonProgress>
     */
    private function progressFor(Student $student, Collection $lessons): Collection
    {
        return LessonProgress::where('student_id', $student->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->get()
            ->keyBy('lesson_id');
    }

    private function student(CurrentSchool $currentSchool): Student
    {
        $membership = $currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);

        return Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
    }

    private function ensureEnrolled(Student $student, Course $course): void
    {
        abort_unless(self::canStudy($student, $course), 404);
    }

    /**
     * Whether the course is published and the student actively enrolled.
     */
    public static function canStudy(Student $student, Course $course): bool
    {
        return $course->isPublished() && CourseEnrollment::where('student_id', $student->id)
            ->where('status', CourseEnrollment::ACTIVE)
            ->whereHas('courseSection', fn (Builder $q) => $q->where('course_id', $course->id))
            ->exists();
    }
}
