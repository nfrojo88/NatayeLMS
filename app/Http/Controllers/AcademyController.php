<?php

namespace App\Http\Controllers;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Certificates;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Members;
use App\Domains\Academy\Models\AcademyCertificate;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyExamDate;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Academy\Models\AcademyLessonProgress;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Academy\StudyPlan;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Video\Enums\VideoProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nataye Academy for members of a school (Decision #112): courses and videos
 * from Nataye for the Grade 6, 8 and 12 exams, opened by a subscription.
 */
class AcademyController extends Controller
{
    public function __construct(
        private readonly Academy $academy,
        private readonly CurrentSchool $currentSchool,
        private readonly Members $members,
        private readonly StudyPlan $studyPlan,
        private readonly Certificates $certificates,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'level' => ['nullable', Rule::enum(ExamLevel::class)],
            'subject' => ['nullable', 'string', 'max:60'],
        ]);
        $courses = AcademyCourse::published()
            ->when($filters['level'] ?? null, fn ($q, $level) => $q->where('exam_level', $level))
            ->when($filters['subject'] ?? null, fn ($q, $subject) => $q->where('subject', $subject))
            ->withCount('lessons')->orderBy('exam_level')->orderBy('subject')->orderBy('title')->get();
        $done = DB::table('academy_lesson_progress')->join('academy_lessons', 'academy_lessons.id', '=', 'academy_lesson_progress.academy_lesson_id')
            ->where('academy_lesson_progress.user_id', $request->user()->id)
            ->groupBy('academy_lessons.academy_course_id')->selectRaw('academy_lessons.academy_course_id as course_id, count(*) as done')
            ->pluck('done', 'course_id');

        return view('academy.index', [
            'courses' => $courses,
            'done' => $done,
            'filters' => $filters,
            'subjects' => AcademyCourse::published()->distinct()->orderBy('subject')->pluck('subject'),
            'subscription' => $this->academy->subscriptionFor($request->user(), $this->currentSchool->require()),
            'hasAccess' => $this->hasAccess($request),
            'isStudent' => $this->members->isStudent(),
            'plan' => $this->members->isStudent() ? $this->studyPlan->summary($request->user(), $this->currentSchool->require()) : null,
            'examDates' => AcademyExamDate::all()->keyBy(fn ($d) => $d->exam_level->value),
        ]);
    }

    /**
     * A student chooses their exam and weekly goal (Decision #116).
     */
    public function savePlan(Request $request): RedirectResponse
    {
        abort_unless($this->members->isStudent(), 403);
        $data = $request->validate([
            'exam_level' => ['required', Rule::enum(ExamLevel::class)],
            'weekly_goal' => ['required', 'integer', 'min:'.StudyPlan::MIN_GOAL, 'max:'.StudyPlan::MAX_GOAL],
        ]);
        $this->studyPlan->save($request->user(), ExamLevel::from($data['exam_level']), (int) $data['weekly_goal']);

        return redirect()->route('academy.index')->with('status', __('Study plan saved.'));
    }

    public function course(Request $request, AcademyCourse $course): View
    {
        abort_unless($course->is_published, 404);

        return view('academy.course', [
            'course' => $course,
            'lessons' => $course->lessons()->get(),
            'completed' => AcademyLessonProgress::where('user_id', $request->user()->id)->whereIn('academy_lesson_id', $course->lessons()->select('id'))->pluck('academy_lesson_id'),
            'hasAccess' => $this->hasAccess($request),
            'progress' => $this->academy->progress($course, $request->user()),
            'certificate' => AcademyCertificate::where('user_id', $request->user()->id)->where('academy_course_id', $course->id)->first(),
        ]);
    }

    public function lesson(Request $request, AcademyLesson $lesson): View|RedirectResponse
    {
        $lesson->load('course');
        abort_unless($lesson->course->is_published, 404);
        if (! $this->academy->canOpen($request->user(), $this->currentSchool->require(), $lesson)) {
            return redirect()->route('academy.subscribe')->with('status', __('Subscribe to Nataye Academy to open “:lesson”.', ['lesson' => $lesson->title]));
        }
        $lessons = $lesson->course->lessons()->get(['id', 'title', 'sequence', 'is_free']);
        $at = $lessons->search(fn (AcademyLesson $l) => $l->id === $lesson->id);

        return view('academy.lesson', [
            'lesson' => $lesson,
            'previous' => $at > 0 ? $lessons[$at - 1] : null,
            'next' => $lessons[$at + 1] ?? null,
            'isDone' => AcademyLessonProgress::where('user_id', $request->user()->id)->where('academy_lesson_id', $lesson->id)->exists(),
            'streamUrl' => $lesson->video_provider === VideoProvider::Upload && $lesson->storage_key
                ? URL::temporarySignedRoute('academy.lessons.stream', now()->addHours(3), ['lesson' => $lesson->id]) : null,
        ]);
    }

    public function done(Request $request, AcademyLesson $lesson): RedirectResponse
    {
        $lesson->load('course');
        abort_unless($lesson->course->is_published && $this->academy->canOpen($request->user(), $this->currentSchool->require(), $lesson), 403);
        AcademyLessonProgress::firstOrCreate(['academy_lesson_id' => $lesson->id, 'user_id' => $request->user()->id], ['completed_at' => now()]);
        $certificate = $this->certificates->issueIfComplete($request->user(), $lesson->course, $this->currentSchool->require());
        $next = $lesson->course->lessons()->where(fn ($q) => $q->where('sequence', '>', $lesson->sequence)
            ->orWhere(fn ($q) => $q->where('sequence', $lesson->sequence)->where('id', '>', $lesson->id)))->first();

        return $next !== null
            ? redirect()->route('academy.lessons.show', $next)->with('status', __('Well done. Here is the next lesson.'))
            : redirect()->route('academy.courses.show', $lesson->course)->with('status', $certificate !== null
                ? __('You have finished this course. Your certificate is ready.')
                : __('You have finished this course.'));
    }

    public function stream(Request $request, AcademyLesson $lesson): BinaryFileResponse
    {
        $lesson->load('course');
        abort_unless($lesson->storage_key !== null && $this->academy->canOpen($request->user(), $this->currentSchool->require(), $lesson), 404);
        $disk = Storage::disk(AcademyLesson::DISK);
        abort_unless($disk->exists($lesson->storage_key), 404);

        return response()->file($disk->path($lesson->storage_key), [
            'Content-Type' => $lesson->mime_type ?? 'video/mp4',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function subscribe(Request $request): View
    {
        $school = $this->currentSchool->require();
        $forSchool = Gate::allows('school.settings.manage');
        $canBuy = $this->members->canBuy();

        return view('academy.subscribe', [
            'subscription' => $this->academy->subscriptionFor($request->user(), $school),
            'forSchool' => $forSchool,
            'canBuy' => $canBuy,
            'children' => $this->members->children($request->user()),
            'isStudent' => $this->members->isStudent(),
            'studentPlans' => $canBuy ? AcademyPlan::active()->where('audience', Audience::Student)->orderBy('months')->get() : collect(),
            'schoolPlans' => $forSchool ? AcademyPlan::active()->where('audience', Audience::School)->orderBy('months')->get() : collect(),
            'requests' => AcademySubscriptionRequest::where('requested_by_user_id', $request->user()->id)->where('school_id', $school->id)
                ->with('plan', 'user')->latest()->limit(10)->get(),
            'payment' => config('academy.payment'),
        ]);
    }

    public function redeem(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30'], 'student_user_id' => ['nullable', 'integer']]);
        $student = $this->members->buyingFor($request->user(), $data['student_user_id'] ?? null);
        $subscription = $this->academy->redeem($data['code'], $student, $request->user());

        return redirect()->route('academy.index')->with('status', __('Code accepted. Nataye Academy is open for :name until :date.', [
            'name' => $student->name, 'date' => $subscription->ends_on->translatedFormat('M j, Y'),
        ]));
    }

    public function request(Request $request): RedirectResponse
    {
        $school = $this->currentSchool->require();
        $data = $request->validate([
            'academy_plan_id' => ['required', 'integer'],
            'student_user_id' => ['nullable', 'integer'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'payment_reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $plan = AcademyPlan::active()->find($data['academy_plan_id']) ?? throw ValidationException::withMessages(['academy_plan_id' => __('Choose a plan from the list.')]);
        if ($plan->audience === Audience::School) {
            abort_unless(Gate::allows('school.settings.manage'), 403);
            $student = null;
        } else {
            $student = $this->members->buyingFor($request->user(), $data['student_user_id'] ?? null);
        }
        $this->academy->requestPlan($request->user(), $school, $plan, $student, $data);

        return back()->with('status', __('Request sent. Nataye will check the payment and open the academy, usually within one working day.'));
    }

    private function hasAccess(Request $request): bool
    {
        return $this->academy->hasAccess($request->user(), $this->currentSchool->require());
    }
}
