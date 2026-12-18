<?php

namespace App\Domains\Academy;

use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionRetry;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How a student is doing in Nataye Academy (Decision #114): lessons
 * finished, practice scores by subject, topics to work on, and the
 * questions they got wrong, which they can try again until they get
 * them right.
 */
class Progress
{
    /** A best score under this (percent) marks a set as one to work on. */
    public const WEAK_BELOW = 60;

    /**
     * Questions whose latest answer (in a finished attempt, or a retry) was wrong,
     * the most recent first. Each carries `last_chosen` and `missed_at`.
     *
     * @return Collection<int, AcademyQuestion>
     */
    public function mistakes(User $user): Collection
    {
        $answers = DB::table('academy_attempt_answers as a')
            ->join('academy_attempts as t', 't.id', '=', 'a.academy_attempt_id')
            ->where('t.user_id', $user->id)->whereNotNull('t.submitted_at')
            ->get(['a.id', 'a.academy_question_id as question', 'a.chosen_option as chosen', 'a.is_correct as ok', 'a.updated_at as at'])
            ->map(fn ($row) => [...(array) $row, 'rank' => 0]);
        $retries = DB::table('academy_question_retries')->where('user_id', $user->id)
            ->get(['id', 'academy_question_id as question', 'chosen_option as chosen', 'is_correct as ok', 'created_at as at'])
            ->map(fn ($row) => [...(array) $row, 'rank' => 1]);

        // On the same second a retry counts after the attempt it follows.
        $latest = $answers->concat($retries)->sortBy([['at', 'asc'], ['rank', 'asc'], ['id', 'asc']])
            ->groupBy('question')->map(fn (Collection $events) => $events->last())
            ->reject(fn (array $event) => (bool) $event['ok']);

        if ($latest->isEmpty()) {
            return collect();
        }

        return AcademyQuestion::whereIn('id', $latest->keys())
            ->whereHas('set', fn ($q) => $q->where('is_published', true))
            ->with('set')->get()
            ->each(function (AcademyQuestion $question) use ($latest) {
                $question->setAttribute('last_chosen', $latest[$question->id]['chosen']);
                $question->setAttribute('missed_at', $latest[$question->id]['at']);
            })
            ->sortByDesc('missed_at')->values();
    }

    public function retry(User $user, AcademyQuestion $question, int $chosen): AcademyQuestionRetry
    {
        return AcademyQuestionRetry::create([
            'user_id' => $user->id,
            'academy_question_id' => $question->id,
            'chosen_option' => $chosen,
            'is_correct' => $chosen === $question->correct_option,
        ]);
    }

    /**
     * Everything the progress page shows for one student.
     *
     * @return array{courses: Collection<int, array{course: AcademyCourse, done: int, total: int, percent: int, last: ?string}>, subjects: Collection<int, array<string, mixed>>, weak: Collection<int, array<string, mixed>>, recent: Collection<int, AcademyAttempt>, finished: int, lessons: int, lastActive: ?string}
     */
    public function summary(User $user): array
    {
        $attempts = AcademyAttempt::where('user_id', $user->id)->whereNotNull('submitted_at')->with('set')->latest('submitted_at')->get();

        $bestBySet = $attempts->groupBy('academy_question_set_id')->map(fn (Collection $tries) => [
            'set' => $tries->first()->set,
            'best' => $tries->max(fn (AcademyAttempt $a) => $a->percent()),
            'tries' => $tries->count(),
            'last' => $tries->first()->submitted_at,
        ]);

        $subjects = $bestBySet->groupBy(fn (array $row) => $row['set']->exam_level->value.'|'.$row['set']->subject)
            ->map(fn (Collection $sets) => [
                'level' => $sets->first()['set']->exam_level,
                'subject' => $sets->first()['set']->subject,
                'sets' => $sets->count(),
                'attempts' => $sets->sum('tries'),
                'average' => (int) round($sets->avg('best')),
                'last' => $sets->max('last'),
            ])
            ->sortBy([fn ($a, $b) => strcmp($a['level']->value, $b['level']->value), fn ($a, $b) => strcmp($a['subject'], $b['subject'])])
            ->values();

        $done = DB::table('academy_lesson_progress')->join('academy_lessons', 'academy_lessons.id', '=', 'academy_lesson_progress.academy_lesson_id')
            ->where('academy_lesson_progress.user_id', $user->id)
            ->groupBy('academy_lessons.academy_course_id')
            ->selectRaw('academy_lessons.academy_course_id as course_id, count(*) as done, max(academy_lesson_progress.completed_at) as last')
            ->get()->keyBy('course_id');
        $courses = AcademyCourse::whereIn('id', $done->keys())->withCount('lessons')->get()
            ->map(fn (AcademyCourse $course) => [
                'course' => $course,
                'done' => (int) $done[$course->id]->done,
                'total' => $course->lessons_count,
                'percent' => $course->lessons_count > 0 ? (int) min(100, round($done[$course->id]->done * 100 / $course->lessons_count)) : 0,
                'last' => $done[$course->id]->last,
            ])
            ->sortByDesc('last')->values();

        $lastActive = collect([$attempts->first()?->submitted_at?->toDateTimeString(), $done->max('last')])->filter()->max();

        return [
            'courses' => $courses,
            'subjects' => $subjects,
            'weak' => $bestBySet->filter(fn (array $row) => $row['best'] < self::WEAK_BELOW)->sortBy('best')->take(5)->values(),
            'recent' => $attempts->take(8),
            'finished' => $attempts->count(),
            'lessons' => (int) $done->sum('done'),
            'lastActive' => $lastActive,
        ];
    }
}
