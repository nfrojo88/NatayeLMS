<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Certificates;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Members;
use App\Domains\Academy\Models\AcademyCertificate;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Academy\Models\AcademyLessonProgress;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Academy\StudyPlan;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Video\Enums\VideoProvider;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nataye Academy for the mobile app (Decision #115): subscription status,
 * paying (codes and payment requests), courses and video lessons. The rules
 * are the web's: free courses and sample lessons are open to everyone, the
 * rest need a subscription.
 */
class AcademyController extends Controller
{
    public function __construct(
        private readonly Academy $academy,
        private readonly Members $members,
        private readonly CurrentSchool $currentSchool,
        private readonly StudyPlan $studyPlan,
        private readonly Certificates $certificates,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public static function presentSubscription(?AcademySubscription $subscription): ?array
    {
        return $subscription === null ? null : [
            'audience' => $subscription->audience->value,
            'starts_on' => $subscription->starts_on->toDateString(),
            'ends_on' => $subscription->ends_on->toDateString(),
        ];
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $canBuy = $this->members->canBuy();
        $forSchool = Gate::allows('school.settings.manage');
        $plans = AcademyPlan::active()->orderBy('months')->get()
            ->filter(fn (AcademyPlan $plan) => $plan->audience === Audience::Student ? $canBuy : $forSchool);

        return response()->json(['data' => [
            'has_access' => $this->academy->hasAccess($user, $this->currentSchool->require()),
            'subscription' => self::presentSubscription($this->academy->subscriptionFor($user, $this->currentSchool->require())),
            'can_buy' => $canBuy,
            'buys_for' => $this->members->isStudent() ? 'self' : ($this->members->isParent() ? 'child' : null),
            'children' => $this->members->isParent() ? $this->members->children($user)->map(fn (User $c) => ['user_id' => $c->id, 'name' => $c->name])->values() : [],
            'plans' => $plans->map(fn (AcademyPlan $plan) => [
                'id' => $plan->id, 'name' => $plan->name, 'audience' => $plan->audience->value, 'months' => $plan->months,
                'price_birr' => $plan->price_birr, 'description' => $plan->description,
            ])->values(),
            'payment' => config('academy.payment'),
            'requests' => AcademySubscriptionRequest::where('requested_by_user_id', $user->id)->with('plan', 'user')->latest()->limit(10)->get()
                ->map(fn (AcademySubscriptionRequest $r) => [
                    'id' => $r->id, 'plan' => $r->plan->name, 'for' => $r->user?->name, 'status' => $r->status->value,
                    'payment_reference' => $r->payment_reference, 'decision_note' => $r->decision_note, 'created_at' => $r->created_at->toIso8601String(),
                ])->values(),
        ]]);
    }

    public function redeem(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30'], 'student_user_id' => ['nullable', 'integer']]);
        $student = $this->members->buyingFor($request->user(), $data['student_user_id'] ?? null);
        $subscription = $this->academy->redeem($data['code'], $student, $request->user());

        return response()->json(['data' => ['for' => $student->name, 'subscription' => self::presentSubscription($subscription)]], 201);
    }

    public function request(Request $request): JsonResponse
    {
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
        $made = $this->academy->requestPlan($request->user(), $this->currentSchool->require(), $plan, $student, $data);

        return response()->json(['data' => ['id' => $made->id, 'status' => $made->status->value],
            'message' => __('Request sent. Nataye will check the payment and open the academy, usually within one working day.')], 201);
    }

    /**
     * The student's study plan: exam countdown, weekly goal, streak and what to do next (Decision #116).
     */
    public function plan(Request $request): JsonResponse
    {
        abort_unless($this->members->isStudent(), 403);
        $summary = $this->studyPlan->summary($request->user(), $this->currentSchool->require());

        return response()->json(['data' => $summary === null ? null : [
            'exam_level' => $summary['plan']->exam_level->value,
            'exam_label' => $summary['plan']->exam_level->label(),
            'exam_on' => $summary['exam']?->exam_on->toDateString(),
            'exam_note' => $summary['exam']?->label,
            'days_left' => $summary['daysLeft'],
            'weekly_goal' => $summary['goal'],
            'week_done' => $summary['weekDone'],
            'streak_days' => $summary['streak'],
            'studied_today' => $summary['studiedToday'],
            'next_lesson' => $summary['nextLesson'] ? ['id' => $summary['nextLesson']->id, 'title' => $summary['nextLesson']->title, 'course_id' => $summary['nextLesson']->academy_course_id] : null,
            'next_set' => $summary['nextSet'] ? ['id' => $summary['nextSet']->id, 'title' => $summary['nextSet']->title, 'kind' => $summary['nextSet']->kind->value] : null,
        ]]);
    }

    public function savePlan(Request $request): JsonResponse
    {
        abort_unless($this->members->isStudent(), 403);
        $data = $request->validate([
            'exam_level' => ['required', Rule::enum(ExamLevel::class)],
            'weekly_goal' => ['required', 'integer', 'min:'.StudyPlan::MIN_GOAL, 'max:'.StudyPlan::MAX_GOAL],
        ]);
        $this->studyPlan->save($request->user(), ExamLevel::from($data['exam_level']), (int) $data['weekly_goal']);

        return $this->plan($request);
    }

    public function courses(Request $request): JsonResponse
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

        return response()->json([
            'data' => $courses->map(fn (AcademyCourse $c) => $this->presentCourse($c, (int) ($done[$c->id] ?? 0)))->values(),
            'meta' => ['subjects' => AcademyCourse::published()->distinct()->orderBy('subject')->pluck('subject')],
        ]);
    }

    public function course(Request $request, AcademyCourse $course): JsonResponse
    {
        abort_unless($course->is_published, 404);
        $lessons = $course->lessons()->get();
        $done = AcademyLessonProgress::where('user_id', $request->user()->id)->whereIn('academy_lesson_id', $lessons->pluck('id'))->pluck('academy_lesson_id');
        $hasAccess = $this->academy->hasAccess($request->user(), $this->currentSchool->require());

        return response()->json(['data' => [
            ...$this->presentCourse($course->setAttribute('lessons_count', $lessons->count()), $done->count()),
            'lessons' => $lessons->map(fn (AcademyLesson $l) => [
                'id' => $l->id, 'title' => $l->title, 'sequence' => $l->sequence, 'is_free' => $l->is_free, 'has_video' => $l->hasVideo(),
                'is_open' => $l->is_free || $course->is_free || $hasAccess, 'is_done' => $done->contains($l->id),
            ])->values(),
        ]]);
    }

    public function lesson(Request $request, AcademyLesson $lesson): JsonResponse
    {
        $this->ensureOpen($request, $lesson);
        $siblings = $lesson->course->lessons()->pluck('id');
        $at = $siblings->search($lesson->id);

        return response()->json(['data' => [
            'id' => $lesson->id,
            'course_id' => $lesson->academy_course_id,
            'course_title' => $lesson->course->title,
            'title' => $lesson->title,
            'sequence' => $lesson->sequence,
            'body_html' => $lesson->body ? (string) $lesson->bodyHtml() : null,
            'video' => $lesson->hasVideo() ? [
                'provider' => $lesson->video_provider?->value,
                'youtube_id' => $lesson->video_provider === VideoProvider::YouTube ? $lesson->provider_video_id : null,
                'embed_url' => $lesson->embedUrl(),
                'stream_url' => $lesson->video_provider === VideoProvider::Upload && $lesson->storage_key ? route('api.v1.academy.lessons.stream', $lesson) : null,
            ] : null,
            'is_done' => AcademyLessonProgress::where('user_id', $request->user()->id)->where('academy_lesson_id', $lesson->id)->exists(),
            'previous_id' => $at > 0 ? $siblings[$at - 1] : null,
            'next_id' => $siblings[$at + 1] ?? null,
        ]]);
    }

    public function stream(Request $request, AcademyLesson $lesson): BinaryFileResponse
    {
        $this->ensureOpen($request, $lesson);
        abort_if($lesson->storage_key === null, 404);
        $disk = Storage::disk(AcademyLesson::DISK);
        abort_unless($disk->exists($lesson->storage_key), 404);

        return response()->file($disk->path($lesson->storage_key), [
            'Content-Type' => $lesson->mime_type ?? 'video/mp4',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function complete(Request $request, AcademyLesson $lesson): JsonResponse
    {
        $this->ensureOpen($request, $lesson);
        AcademyLessonProgress::firstOrCreate(['academy_lesson_id' => $lesson->id, 'user_id' => $request->user()->id], ['completed_at' => now()]);
        $certificate = $this->certificates->issueIfComplete($request->user(), $lesson->course, $this->currentSchool->require());

        return response()->json(['data' => [
            'progress' => $this->academy->progress($lesson->course, $request->user()),
            'certificate' => $certificate === null ? null : self::presentCertificate($certificate),
        ]]);
    }

    /**
     * Certificates of the student (and, for parents, of their children).
     */
    public function certificates(Request $request): JsonResponse
    {
        $user = $request->user();
        $children = $this->members->isParent() ? $this->members->children($user, academicOnly: true) : collect();

        return response()->json(['data' => AcademyCertificate::whereIn('user_id', $children->pluck('id')->push($user->id))
            ->latest('issued_at')->get()->map(fn (AcademyCertificate $c) => self::presentCertificate($c))->values()]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function presentCertificate(AcademyCertificate $certificate): array
    {
        return [
            'code' => $certificate->code,
            'student_user_id' => $certificate->user_id,
            'student_name' => $certificate->student_name,
            'course_id' => $certificate->academy_course_id,
            'course_title' => $certificate->course_title,
            'lessons' => $certificate->lessons,
            'issued_on' => $certificate->issued_at->toDateString(),
            'check_url' => route('certificates.check', ['code' => $certificate->code]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentCourse(AcademyCourse $course, int $done): array
    {
        $total = (int) $course->getAttribute('lessons_count');

        return [
            'id' => $course->id,
            'title' => $course->title,
            'description' => $course->description,
            'exam_level' => $course->exam_level->value,
            'exam_label' => $course->exam_level->label(),
            'subject' => $course->subject,
            'language_code' => $course->language_code,
            'is_free' => $course->is_free,
            'lessons_count' => $total,
            'lessons_done' => $done,
            'percent' => $total > 0 ? (int) min(100, round($done * 100 / $total)) : 0,
        ];
    }

    /**
     * A locked lesson answers 402 so the app can offer a subscription.
     */
    private function ensureOpen(Request $request, AcademyLesson $lesson): void
    {
        $lesson->load('course');
        abort_unless($lesson->course->is_published, 404);
        if (! $this->academy->canOpen($request->user(), $this->currentSchool->require(), $lesson)) {
            abort(response()->json(['message' => __('Subscribe to Nataye Academy to open “:lesson”.', ['lesson' => $lesson->title]), 'code' => 'subscription_required'], 402));
        }
    }
}
