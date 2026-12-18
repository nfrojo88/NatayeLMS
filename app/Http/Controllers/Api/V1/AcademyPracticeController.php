<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Members;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyAttemptAnswer;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Practice;
use App\Domains\Academy\Progress;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Exam practice, progress and mistakes for the mobile app (Decision #115).
 * Right answers are only sent once they may be seen: straight after each
 * answer in topic practice, and when a timed paper is handed in.
 */
class AcademyPracticeController extends Controller
{
    public function __construct(
        private readonly Practice $practice,
        private readonly Progress $progress,
        private readonly Academy $academy,
        private readonly Members $members,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function sets(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'level' => ['nullable', Rule::enum(ExamLevel::class)],
            'kind' => ['nullable', Rule::enum(SetKind::class)],
            'subject' => ['nullable', 'string', 'max:60'],
        ]);
        $sets = AcademyQuestionSet::published()->has('questions')
            ->when($filters['level'] ?? null, fn ($q, $v) => $q->where('exam_level', $v))
            ->when($filters['kind'] ?? null, fn ($q, $v) => $q->where('kind', $v))
            ->when($filters['subject'] ?? null, fn ($q, $v) => $q->where('subject', $v))
            ->withCount('questions')->orderBy('exam_level')->orderBy('subject')->orderBy('kind')->orderBy('unit')->orderByDesc('year')->orderBy('title')->get();
        $best = $this->best($request, $sets->pluck('id'));

        return response()->json([
            'data' => $sets->map(fn (AcademyQuestionSet $s) => $this->presentSet($request, $s, $best[$s->id] ?? null))->values(),
            'meta' => ['subjects' => AcademyQuestionSet::published()->distinct()->orderBy('subject')->pluck('subject')],
        ]);
    }

    public function set(Request $request, AcademyQuestionSet $set): JsonResponse
    {
        abort_unless($set->is_published, 404);
        $set->loadCount('questions');
        $attempts = AcademyAttempt::where('academy_question_set_id', $set->id)->where('user_id', $request->user()->id)->latest('id')->limit(10)->get();

        return response()->json(['data' => [
            ...$this->presentSet($request, $set, $attempts->whereNotNull('submitted_at')->max(fn (AcademyAttempt $a) => $a->percent())),
            'instructions' => $set->instructions,
            'attempts' => $attempts->map(fn (AcademyAttempt $a) => [
                'id' => $a->id, 'started_at' => $a->started_at->toIso8601String(), 'submitted_at' => $a->submitted_at?->toIso8601String(),
                'score' => $a->score, 'total' => $a->total, 'percent' => $a->isFinished() ? $a->percent() : null,
            ])->values(),
        ]]);
    }

    public function start(Request $request, AcademyQuestionSet $set): JsonResponse
    {
        abort_unless($set->is_published, 404);
        if (! $this->practice->canOpen($request->user(), $this->currentSchool->require(), $set)) {
            return $this->locked($set);
        }

        return $this->attemptResponse($this->practice->start($set, $request->user()), 201);
    }

    public function attempt(Request $request, AcademyAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        $this->practice->closeIfExpired($attempt);

        return $this->attemptResponse($attempt);
    }

    public function answer(Request $request, AcademyAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        abort_if($attempt->set->kind->isTimed(), 404);
        $data = $request->validate(['question_id' => ['required', 'integer'], 'chosen' => ['required', 'integer', 'min:0', 'max:4']]);
        $question = AcademyQuestion::where('academy_question_set_id', $attempt->academy_question_set_id)->findOrFail($data['question_id']);
        $answer = $this->practice->answer($attempt, $question, (int) $data['chosen']);
        $attempt->refresh();

        return response()->json(['data' => [
            ...$this->presentQuestion($question, $answer, true),
            'attempt' => ['id' => $attempt->id, 'finished' => $attempt->isFinished(), 'score' => $attempt->score, 'total' => $attempt->total,
                'answered' => $attempt->answers()->count(), 'correct' => $attempt->answers()->where('is_correct', true)->count()],
        ]]);
    }

    public function submit(Request $request, AcademyAttempt $attempt): JsonResponse
    {
        $this->own($request, $attempt);
        abort_unless($attempt->set->kind->isTimed(), 404);
        $data = $request->validate(['answers' => ['nullable', 'array'], 'answers.*' => ['nullable', 'integer', 'min:0', 'max:4']]);

        return $this->attemptResponse($this->practice->submit($attempt, $data['answers'] ?? []));
    }

    public function progress(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $this->members->progressOf($user, $request->filled('child') ? (int) $request->query('child') : null);
        $summary = $this->progress->summary($student);
        $own = $student->id === $user->id;

        return response()->json(['data' => [
            'student' => ['user_id' => $student->id, 'name' => $student->name],
            'children' => $this->members->isParent() ? $this->members->children($user, academicOnly: true)->map(fn ($c) => ['user_id' => $c->id, 'name' => $c->name])->values() : [],
            'subscription' => AcademyController::presentSubscription($this->academy->subscriptionFor($student, $this->currentSchool->require())),
            'lessons_finished' => $summary['lessons'],
            'sets_finished' => $summary['finished'],
            'last_active' => $summary['lastActive'],
            'mistakes' => $own ? $this->progress->mistakes($student)->count() : null,
            'weak_below' => Progress::WEAK_BELOW,
            'courses' => $summary['courses']->map(fn (array $r) => ['id' => $r['course']->id, 'title' => $r['course']->title, 'done' => $r['done'], 'total' => $r['total'], 'percent' => $r['percent']])->values(),
            'subjects' => $summary['subjects']->map(fn (array $r) => ['exam_level' => $r['level']->value, 'subject' => $r['subject'], 'sets' => $r['sets'], 'attempts' => $r['attempts'], 'average' => $r['average']])->values(),
            'work_on' => $summary['weak']->map(fn (array $r) => ['set_id' => $r['set']->id, 'title' => $r['set']->title, 'subject' => $r['set']->subject, 'best' => $r['best']])->values(),
            'recent' => $summary['recent']->map(fn (AcademyAttempt $a) => ['attempt_id' => $own ? $a->id : null, 'set_id' => $a->academy_question_set_id, 'title' => $a->set->title,
                'kind' => $a->set->kind->value, 'submitted_at' => $a->submitted_at->toIso8601String(), 'score' => $a->score, 'total' => $a->total, 'percent' => $a->percent()])->values(),
        ]]);
    }

    public function mistakes(Request $request): JsonResponse
    {
        $school = $this->currentSchool->require();
        $mistakes = $this->progress->mistakes($request->user());

        return response()->json([
            'data' => $mistakes->take(50)->map(fn (AcademyQuestion $q) => [
                ...$this->presentQuestion($q, null, false),
                'set' => ['id' => $q->set->id, 'title' => $q->set->title, 'subject' => $q->set->subject, 'exam_level' => $q->set->exam_level->value],
                'last_chosen' => $q->getAttribute('last_chosen') === null ? null : (int) $q->getAttribute('last_chosen'),
                'is_locked' => ! $this->practice->canOpen($request->user(), $school, $q->set),
            ])->values(),
            'meta' => ['total' => $mistakes->count()],
        ]);
    }

    public function retry(Request $request, AcademyQuestion $question): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->progress->mistakes($user)->contains('id', $question->id), 404);
        $question->load('set');
        if (! $this->practice->canOpen($user, $this->currentSchool->require(), $question->set)) {
            return $this->locked($question->set);
        }
        $data = $request->validate(['chosen' => ['required', 'integer', 'min:0', 'max:'.(count($question->options) - 1)]]);
        $retry = $this->progress->retry($user, $question, (int) $data['chosen']);

        return response()->json(['data' => [
            'is_correct' => $retry->is_correct,
            'correct_option' => $question->correct_option,
            'explanation_html' => $question->explanation ? (string) $question->explanationHtml() : null,
            'cleared' => $retry->is_correct,
        ]]);
    }

    private function attemptResponse(AcademyAttempt $attempt, int $status = 200): JsonResponse
    {
        $attempt->loadMissing('set');
        $questions = $attempt->set->questions()->get();
        $answers = $attempt->answers()->get()->keyBy('academy_question_id');
        $finished = $attempt->isFinished();
        // Topic practice shows each answer once given; timed papers only when handed in.
        $reveal = $finished || ! $attempt->set->kind->isTimed();

        return response()->json(['data' => [
            'id' => $attempt->id,
            'set' => ['id' => $attempt->set->id, 'title' => $attempt->set->title, 'kind' => $attempt->set->kind->value, 'is_timed' => $attempt->set->kind->isTimed()],
            'started_at' => $attempt->started_at->toIso8601String(),
            'deadline_at' => $attempt->deadline_at?->toIso8601String(),
            'seconds_left' => ! $finished && $attempt->deadline_at ? max(0, (int) now()->diffInSeconds($attempt->deadline_at, false)) : null,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'finished' => $finished,
            'score' => $attempt->score,
            'total' => $attempt->total,
            'percent' => $finished ? $attempt->percent() : null,
            'questions' => $questions->map(fn (AcademyQuestion $q) => $this->presentQuestion($q, $answers->get($q->id), $reveal && ($finished || $answers->has($q->id))))->values(),
        ]], $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentQuestion(AcademyQuestion $question, ?AcademyAttemptAnswer $answer, bool $reveal): array
    {
        return [
            'id' => $question->id,
            'sequence' => $question->sequence,
            'body_html' => (string) $question->bodyHtml(),
            'options' => $question->options,
            'chosen' => $answer?->chosen_option,
            'is_correct' => $reveal && $answer !== null ? $answer->is_correct : null,
            'correct_option' => $reveal ? $question->correct_option : null,
            'explanation_html' => $reveal && $question->explanation ? (string) $question->explanationHtml() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSet(Request $request, AcademyQuestionSet $set, ?int $best): array
    {
        return [
            'id' => $set->id,
            'kind' => $set->kind->value,
            'kind_label' => $set->kind->label(),
            'exam_level' => $set->exam_level->value,
            'exam_label' => $set->exam_level->label(),
            'subject' => $set->subject,
            'title' => $set->title,
            'unit' => $set->unit,
            'year' => $set->year,
            'duration_minutes' => $set->duration_minutes,
            'is_free' => $set->is_free,
            'is_open' => $this->practice->canOpen($request->user(), $this->currentSchool->require(), $set),
            'questions_count' => (int) $set->getAttribute('questions_count'),
            'best_percent' => $best,
        ];
    }

    /**
     * @param  Collection<int, int>  $setIds
     * @return Collection<int, int>
     */
    private function best(Request $request, Collection $setIds): Collection
    {
        return AcademyAttempt::where('user_id', $request->user()->id)->whereNotNull('submitted_at')->whereIn('academy_question_set_id', $setIds)->get()
            ->groupBy('academy_question_set_id')->map(fn (Collection $a) => (int) $a->max(fn (AcademyAttempt $x) => $x->percent()));
    }

    private function locked(AcademyQuestionSet $set): JsonResponse
    {
        return response()->json(['message' => __('Subscribe to Nataye Academy to practise “:set”.', ['set' => $set->title]), 'code' => 'subscription_required'], 402);
    }

    private function own(Request $request, AcademyAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
        $attempt->loadMissing('set');
    }
}
