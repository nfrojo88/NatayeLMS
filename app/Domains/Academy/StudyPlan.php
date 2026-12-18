<?php

namespace App\Domains\Academy;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyExamDate;
use App\Domains\Academy\Models\AcademyLesson;
use App\Domains\Academy\Models\AcademyLessonProgress;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademyStudyPlan;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The student's road to their exam (Decision #116): days left, this week's
 * goal, a daily streak, the next lesson to watch and a practice set to try.
 * Days follow Addis Ababa time; weeks start on Monday.
 */
class StudyPlan
{
    public const MIN_GOAL = 1;

    public const MAX_GOAL = 30;

    public const DEFAULT_GOAL = 5;

    /** How far back the streak looks. */
    public const STREAK_DAYS = 120;

    public function __construct(private readonly Academy $academy, private readonly Practice $practice) {}

    public function of(User $user): ?AcademyStudyPlan
    {
        return AcademyStudyPlan::where('user_id', $user->id)->first();
    }

    public function save(User $user, ExamLevel $level, int $goal): AcademyStudyPlan
    {
        return AcademyStudyPlan::updateOrCreate(['user_id' => $user->id], [
            'exam_level' => $level, 'weekly_goal' => max(self::MIN_GOAL, min(self::MAX_GOAL, $goal)),
        ]);
    }

    public function examDate(ExamLevel $level): ?AcademyExamDate
    {
        return AcademyExamDate::where('exam_level', $level)->first();
    }

    /**
     * Everything the plan card shows, or null without a plan.
     *
     * @return array{plan: AcademyStudyPlan, exam: ?AcademyExamDate, daysLeft: ?int, weekDone: int, goal: int, streak: int, studiedToday: bool, nextLesson: ?AcademyLesson, nextSet: ?AcademyQuestionSet}|null
     */
    public function summary(User $user, ?School $school): ?array
    {
        $plan = $this->of($user);
        if ($plan === null) {
            return null;
        }

        $today = CarbonImmutable::now(Academy::TIMEZONE)->startOfDay();
        $exam = $this->examDate($plan->exam_level);
        $examDay = $exam ? CarbonImmutable::parse($exam->exam_on->toDateString(), Academy::TIMEZONE) : null;
        $days = $this->activeDays($user, $today->subDays(self::STREAK_DAYS));
        $weekStart = $today->startOfWeek(CarbonImmutable::MONDAY);

        return [
            'plan' => $plan,
            'exam' => $exam,
            'daysLeft' => $examDay !== null && $examDay->greaterThanOrEqualTo($today) ? (int) $today->diffInDays($examDay) : null,
            'weekDone' => $this->activityCount($user, $weekStart),
            'goal' => $plan->weekly_goal,
            'streak' => $this->streak($days, $today),
            'studiedToday' => $days->contains($today->toDateString()),
            'nextLesson' => $this->nextLesson($user, $school, $plan->exam_level),
            'nextSet' => $this->nextSet($user, $school, $plan->exam_level),
        ];
    }

    /**
     * Lessons finished and practice sets handed in since the given moment.
     */
    private function activityCount(User $user, CarbonImmutable $since): int
    {
        $utc = $since->utc();

        return AcademyLessonProgress::where('user_id', $user->id)->where('completed_at', '>=', $utc)->count()
            + AcademyAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')->where('submitted_at', '>=', $utc)->count();
    }

    /**
     * Days (Y-m-d, Addis Ababa) with a lesson finished or a set handed in.
     *
     * @return Collection<int, string>
     */
    private function activeDays(User $user, CarbonImmutable $since): Collection
    {
        $utc = $since->utc();
        $lessons = AcademyLessonProgress::where('user_id', $user->id)->where('completed_at', '>=', $utc)->pluck('completed_at');
        $attempts = AcademyAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')->where('submitted_at', '>=', $utc)->pluck('submitted_at');

        return $lessons->concat($attempts)
            ->map(fn ($at) => CarbonImmutable::parse($at)->setTimezone(Academy::TIMEZONE)->toDateString())
            ->unique()->values();
    }

    /**
     * Days in a row with study, ending today (or yesterday, so a streak
     * is not lost before today's study is done).
     *
     * @param  Collection<int, string>  $days
     */
    private function streak(Collection $days, CarbonImmutable $today): int
    {
        $day = $days->contains($today->toDateString()) ? $today : $today->subDay();
        $streak = 0;
        while ($days->contains($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }

        return $streak;
    }

    /**
     * The next unfinished lesson the student may open: in the course of their
     * exam they worked on last, else the first course of their exam.
     */
    private function nextLesson(User $user, ?School $school, ExamLevel $level): ?AcademyLesson
    {
        $courses = AcademyCourse::published()->where('exam_level', $level)->with('lessons')->orderBy('subject')->orderBy('title')->get();
        if ($courses->isEmpty()) {
            return null;
        }
        $done = AcademyLessonProgress::where('user_id', $user->id)
            ->whereIn('academy_lesson_id', $courses->flatMap(fn (AcademyCourse $c) => $c->lessons->pluck('id')))
            ->orderByDesc('completed_at')->get(['academy_lesson_id', 'completed_at']);
        $doneIds = $done->pluck('academy_lesson_id');

        $lastCourse = $done->isEmpty() ? null : $courses->first(fn (AcademyCourse $c) => $c->lessons->contains('id', $done->first()->academy_lesson_id));
        $ordered = $lastCourse === null ? $courses : $courses->reject(fn ($c) => $c->id === $lastCourse->id)->prepend($lastCourse);

        foreach ($ordered as $course) {
            foreach ($course->lessons as $lesson) {
                if (! $doneIds->contains($lesson->id) && $this->academy->canOpen($user, $school, $lesson->setRelation('course', $course))) {
                    return $lesson;
                }
            }
        }

        return null;
    }

    /**
     * A practice set to try next: one not tried yet (topics first), else the
     * one with the lowest best score under the "work on" line.
     */
    private function nextSet(User $user, ?School $school, ExamLevel $level): ?AcademyQuestionSet
    {
        $sets = AcademyQuestionSet::published()->has('questions')->where('exam_level', $level)
            ->orderBy('subject')->orderBy('unit')->orderBy('title')->get()
            ->filter(fn (AcademyQuestionSet $s) => $this->practice->canOpen($user, $school, $s))
            ->sortBy(fn (AcademyQuestionSet $s) => $s->kind === SetKind::Topic ? 0 : 1)->values();
        $best = AcademyAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')->whereIn('academy_question_set_id', $sets->pluck('id'))->get()
            ->groupBy('academy_question_set_id')->map(fn (Collection $a) => (int) $a->max(fn (AcademyAttempt $x) => $x->percent()));

        return $sets->first(fn (AcademyQuestionSet $s) => ! $best->has($s->id))
            ?? $sets->filter(fn (AcademyQuestionSet $s) => $best[$s->id] < Progress::WEAK_BELOW)->sortBy(fn ($s) => $best[$s->id])->first();
    }
}
