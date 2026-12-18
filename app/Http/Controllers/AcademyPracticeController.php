<?php

namespace App\Http\Controllers;

use App\Domains\Academy\Academy;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyAttempt;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Practice;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Exam practice in Nataye Academy (Decision #113): topic sets, timed mock
 * exams and past papers, with scores and a review of every answer.
 */
class AcademyPracticeController extends Controller
{
    public function __construct(
        private readonly Practice $practice,
        private readonly Academy $academy,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(Request $request): View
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
            ->withCount('questions')->orderBy('exam_level')->orderBy('subject')->orderBy('unit')->orderByDesc('year')->orderBy('title')->get();
        $best = AcademyAttempt::where('user_id', $request->user()->id)->whereNotNull('submitted_at')->whereIn('academy_question_set_id', $sets->pluck('id'))
            ->get()->groupBy('academy_question_set_id')->map(fn ($attempts) => $attempts->max(fn (AcademyAttempt $a) => $a->percent()));

        return view('academy.practice.index', [
            'groups' => $sets->groupBy(fn (AcademyQuestionSet $s) => $s->kind->value),
            'best' => $best,
            'filters' => $filters,
            'subjects' => AcademyQuestionSet::published()->distinct()->orderBy('subject')->pluck('subject'),
            'subscription' => $this->academy->subscriptionFor($request->user(), $this->currentSchool->require()),
            'hasAccess' => $this->academy->hasAccess($request->user(), $this->currentSchool->require()),
        ]);
    }

    public function show(Request $request, AcademyQuestionSet $set): View
    {
        abort_unless($set->is_published, 404);

        return view('academy.practice.show', [
            'set' => $set,
            'count' => $set->questions()->count(),
            'canOpen' => $this->practice->canOpen($request->user(), $this->currentSchool->require(), $set),
            'attempts' => AcademyAttempt::where('academy_question_set_id', $set->id)->where('user_id', $request->user()->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function start(Request $request, AcademyQuestionSet $set): RedirectResponse
    {
        abort_unless($set->is_published, 404);
        if (! $this->practice->canOpen($request->user(), $this->currentSchool->require(), $set)) {
            return redirect()->route('academy.subscribe')->with('status', __('Subscribe to Nataye Academy to practise “:set”.', ['set' => $set->title]));
        }

        return redirect()->route('academy.attempts.show', $this->practice->start($set, $request->user()));
    }

    public function attempt(Request $request, AcademyAttempt $attempt): View|RedirectResponse
    {
        $this->own($request, $attempt);
        $attempt->load('set');
        $this->practice->closeIfExpired($attempt);
        $questions = $attempt->set->questions()->get();
        $answers = $attempt->answers()->get()->keyBy('academy_question_id');

        if ($attempt->set->kind->isTimed()) {
            return $attempt->isFinished()
                ? redirect()->route('academy.attempts.result', $attempt)
                : view('academy.practice.exam', ['attempt' => $attempt, 'questions' => $questions]);
        }

        // Topic practice: show the answer to the question just answered, else the next question.
        $just = $questions->firstWhere('id', (int) $request->query('q'));
        if ($just !== null && $answers->has($just->id)) {
            return view('academy.practice.feedback', [
                'attempt' => $attempt, 'question' => $just, 'answer' => $answers[$just->id],
                'position' => $questions->search(fn ($q) => $q->id === $just->id) + 1, 'total' => $questions->count(),
            ]);
        }
        if ($attempt->isFinished()) {
            return redirect()->route('academy.attempts.result', $attempt);
        }
        $next = $questions->first(fn (AcademyQuestion $q) => ! $answers->has($q->id));

        return view('academy.practice.question', [
            'attempt' => $attempt, 'question' => $next,
            'position' => $questions->search(fn ($q) => $q->id === $next->id) + 1, 'total' => $questions->count(),
            'correct' => $answers->where('is_correct', true)->count(), 'answered' => $answers->count(),
        ]);
    }

    public function answer(Request $request, AcademyAttempt $attempt): RedirectResponse
    {
        $this->own($request, $attempt);
        $attempt->load('set');
        abort_if($attempt->set->kind->isTimed(), 404);
        $data = $request->validate(['question_id' => ['required', 'integer'], 'chosen' => ['required', 'integer', 'min:0', 'max:4']], [
            'chosen.required' => __('Choose one of the answers.'),
        ]);
        $question = AcademyQuestion::where('academy_question_set_id', $attempt->academy_question_set_id)->findOrFail($data['question_id']);
        $this->practice->answer($attempt, $question, (int) $data['chosen']);

        return redirect()->route('academy.attempts.show', [$attempt, 'q' => $question->id]);
    }

    public function submit(Request $request, AcademyAttempt $attempt): RedirectResponse
    {
        $this->own($request, $attempt);
        $attempt->load('set');
        abort_unless($attempt->set->kind->isTimed(), 404);
        $data = $request->validate(['answers' => ['nullable', 'array'], 'answers.*' => ['nullable', 'integer', 'min:0', 'max:4']]);
        $this->practice->submit($attempt, $data['answers'] ?? []);

        return redirect()->route('academy.attempts.result', $attempt);
    }

    public function result(Request $request, AcademyAttempt $attempt): View|RedirectResponse
    {
        $this->own($request, $attempt);
        $attempt->load('set');
        $this->practice->closeIfExpired($attempt);
        if (! $attempt->isFinished()) {
            return redirect()->route('academy.attempts.show', $attempt);
        }

        return view('academy.practice.result', [
            'attempt' => $attempt,
            'questions' => $attempt->set->questions()->get(),
            'answers' => $attempt->answers()->get()->keyBy('academy_question_id'),
        ]);
    }

    private function own(Request $request, AcademyAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }
}
