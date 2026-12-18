<?php

namespace App\Http\Controllers\Platform;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\RequestStatus;
use App\Domains\Academy\Models\AcademyAccessCode;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyExamDate;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademySubscription;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Nataye's view of the academy (Decision #114): subscriptions and money,
 * who is learning, what is used most, and which questions are hardest.
 */
class AcademyOverviewController extends Controller
{
    public const ENDING_DAYS = 14;

    public const HARD_MIN_ANSWERS = 3;

    public function __construct(private readonly Academy $academy) {}

    public function index(): View
    {
        $today = $this->academy->today();
        $now = CarbonImmutable::now(Academy::TIMEZONE);
        $monthStart = $now->startOfMonth()->utc();
        $since = now()->subDays(30);

        $startedThisMonth = AcademySubscription::whereNull('cancelled_at')->where('created_at', '>=', $monthStart)->with('plan')->get();

        $learners = DB::table('academy_attempts')->where('started_at', '>=', now()->subDays(7))->select('user_id')
            ->union(DB::table('academy_lesson_progress')->where('completed_at', '>=', now()->subDays(7))->select('user_id'))
            ->get()->pluck('user_id')->unique()->count();

        $ending = AcademySubscription::activeOn($today)->whereDate('ends_on', '<=', $now->addDays(self::ENDING_DAYS)->toDateString())
            ->with('school', 'user', 'plan')->orderBy('ends_on')->get()
            ->reject(fn (AcademySubscription $s) => AcademySubscription::whereNull('cancelled_at')->where('audience', $s->audience)
                ->where($s->audience === Audience::School ? 'school_id' : 'user_id', $s->audience === Audience::School ? $s->school_id : $s->user_id)
                ->whereDate('starts_on', '>', $s->ends_on->toDateString())->exists())
            ->values();

        $setUse = DB::table('academy_attempts')->whereNotNull('submitted_at')->where('submitted_at', '>=', $since)->where('total', '>', 0)
            ->groupBy('academy_question_set_id')
            ->selectRaw('academy_question_set_id as set_id, count(*) as attempts, count(distinct user_id) as students, avg(score * 100 / total) as average')
            ->orderByDesc('attempts')->limit(8)->get();
        $sets = AcademyQuestionSet::whereIn('id', $setUse->pluck('set_id'))->get()->keyBy('id');

        $courseUse = DB::table('academy_lesson_progress')->join('academy_lessons', 'academy_lessons.id', '=', 'academy_lesson_progress.academy_lesson_id')
            ->where('academy_lesson_progress.completed_at', '>=', $since)
            ->groupBy('academy_lessons.academy_course_id')
            ->selectRaw('academy_lessons.academy_course_id as course_id, count(*) as lessons, count(distinct academy_lesson_progress.user_id) as students')
            ->orderByDesc('lessons')->limit(8)->get();
        $courses = AcademyCourse::whereIn('id', $courseUse->pluck('course_id'))->get()->keyBy('id');

        $hard = DB::table('academy_attempt_answers as a')->join('academy_attempts as t', 't.id', '=', 'a.academy_attempt_id')
            ->whereNotNull('t.submitted_at')
            ->groupBy('a.academy_question_id')
            ->selectRaw('a.academy_question_id as question_id, count(*) as answers, sum(case when a.is_correct then 1 else 0 end) as correct')
            ->havingRaw('count(*) >= ? and sum(case when a.is_correct then 1 else 0 end) < count(*)', [self::HARD_MIN_ANSWERS])
            ->orderByRaw('sum(case when a.is_correct then 1 else 0 end) / count(*) asc')->orderByDesc('answers')->limit(8)->get();
        $questions = AcademyQuestion::whereIn('id', $hard->pluck('question_id'))->with('set')->get()->keyBy('id');

        return view('platform.academy.overview', [
            'activeSchools' => AcademySubscription::activeOn($today)->where('audience', Audience::School)->distinct()->count('school_id'),
            'activeStudents' => AcademySubscription::activeOn($today)->where('audience', Audience::Student)->distinct()->count('user_id'),
            'pending' => AcademySubscriptionRequest::where('status', RequestStatus::Pending)->count(),
            'codesUnused' => AcademyAccessCode::whereNull('used_at')->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', $today))->count(),
            'codesUsedThisMonth' => AcademyAccessCode::where('used_at', '>=', $monthStart)->count(),
            'startedThisMonth' => $startedThisMonth->count(),
            'valueThisMonth' => $startedThisMonth->sum(fn (AcademySubscription $s) => $s->plan->price_birr),
            'learners' => $learners,
            'ending' => $ending,
            'endingDays' => self::ENDING_DAYS,
            'setUse' => $setUse->filter(fn ($row) => $sets->has($row->set_id))->map(fn ($row) => ['set' => $sets[$row->set_id], 'attempts' => (int) $row->attempts, 'students' => (int) $row->students, 'average' => (int) round((float) $row->average)])->values(),
            'courseUse' => $courseUse->filter(fn ($row) => $courses->has($row->course_id))->map(fn ($row) => ['course' => $courses[$row->course_id], 'lessons' => (int) $row->lessons, 'students' => (int) $row->students])->values(),
            'hard' => $hard->filter(fn ($row) => $questions->has($row->question_id))->map(fn ($row) => ['question' => $questions[$row->question_id], 'answers' => (int) $row->answers, 'percent' => (int) round($row->correct * 100 / $row->answers)])->values(),
            'month' => $now->translatedFormat('F Y'),
            'examDates' => AcademyExamDate::all()->keyBy(fn (AcademyExamDate $d) => $d->exam_level->value),
        ]);
    }

    /**
     * The national exam dates students count down to (Decision #116). A blank date removes one.
     */
    public function examDates(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (ExamLevel::cases() as $level) {
            $rules["dates.{$level->value}.exam_on"] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01'];
            $rules["dates.{$level->value}.label"] = ['nullable', 'string', 'max:120'];
        }
        $data = $request->validate($rules)['dates'] ?? [];

        foreach (ExamLevel::cases() as $level) {
            $row = $data[$level->value] ?? [];
            if (empty($row['exam_on'])) {
                AcademyExamDate::where('exam_level', $level)->delete();

                continue;
            }
            AcademyExamDate::updateOrCreate(['exam_level' => $level], ['exam_on' => $row['exam_on'], 'label' => $row['label'] ?? null]);
        }

        return redirect()->route('platform.academy.overview')->with('status', __('Exam dates saved.'));
    }
}
