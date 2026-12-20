<?php

namespace App\Http\Controllers\School\Assessment;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Subject;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\Assessments\Models\QuestionBankItem;
use App\Domains\Assessments\QuestionBank;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The school question bank (Decision #124): every teacher who sets tests
 * can browse and reuse it; the author of an item, or staff who approve
 * results, can change or remove it.
 */
class QuestionBankController extends Controller
{
    public const PERMISSIONS = ['assessments.manage', 'results.approve'];

    public function __construct(private readonly QuestionBank $bank) {}

    public function index(Request $request): View
    {
        $this->ensureAccess();
        $filters = $this->filters($request);

        $items = $this->filtered(QuestionBankItem::query(), $filters)
            ->with(['subject', 'grade', 'author'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('school.question-bank.index', [
            'items' => $items,
            'stats' => $this->bank->stats($items->getCollection()->pluck('id')),
            'filters' => $filters,
            'subjects' => Subject::orderBy('name')->get(),
            'grades' => Grade::orderBy('sequence')->get(),
            'topics' => $this->bank->topics($filters['subject_id']),
            'total' => QuestionBankItem::count(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureAccess();

        return $this->form(new QuestionBankItem([
            'subject_id' => $request->integer('subject_id') ?: null,
            'grade_id' => $request->integer('grade_id') ?: null,
            'topic' => $request->string('topic')->toString() ?: null,
            'points' => 1,
            'question_type' => QuestionType::MultipleChoice,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAccess();
        $item = $this->bank->save($this->validated($request), $request->user());

        return redirect()->route('school.question-bank.create', [
            'subject_id' => $item->subject_id, 'grade_id' => $item->grade_id, 'topic' => $item->topic,
        ])->with('status', __('Question saved to the bank. Add another?'));
    }

    public function edit(QuestionBankItem $item): View
    {
        $this->ensureCanChange($item);

        return $this->form($item);
    }

    public function update(Request $request, QuestionBankItem $item): RedirectResponse
    {
        $this->ensureCanChange($item);
        $this->bank->save($this->validated($request), $request->user(), $item);

        return redirect()->route('school.question-bank.index', ['subject_id' => $item->subject_id])
            ->with('status', __('Question updated. Quizzes that already use it keep their copy.'));
    }

    public function destroy(QuestionBankItem $item): RedirectResponse
    {
        $this->ensureCanChange($item);
        $item->delete();

        return back()->with('status', __('Question removed from the bank. Quizzes that used it keep their copy.'));
    }

    /**
     * Pick bank questions for a draft quiz.
     */
    public function pick(Request $request, Assessment $assessment): View|RedirectResponse
    {
        $offering = $this->offering($assessment);
        if ($assessment->status !== AssessmentStatus::Draft) {
            return redirect()->route('school.assessments.show', $assessment)
                ->withErrors(['question_text' => __('Questions can only be changed while the quiz is a draft.')]);
        }
        $filters = $this->filters($request);
        $filters['subject_id'] = $offering->subject_id;

        $items = $this->filtered($this->bank->forOffering($offering), [...$filters, 'grade_id' => null])
            ->with(['grade', 'author'])
            ->orderBy('topic')->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('school.question-bank.pick', [
            'assessment' => $assessment,
            'offering' => $offering,
            'items' => $items,
            'stats' => $this->bank->stats($items->getCollection()->pluck('id')),
            'have' => $assessment->questions()->whereNotNull('bank_item_id')->pluck('bank_item_id')->all(),
            'filters' => $filters,
            'topics' => $this->bank->forOffering($offering)->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'),
            'available' => $this->bank->forOffering($offering)->count(),
        ]);
    }

    public function add(Request $request, Assessment $assessment): RedirectResponse
    {
        $offering = $this->offering($assessment);
        $data = $request->validate([
            'items' => ['required', 'array', 'max:100'],
            'items.*' => ['integer'],
        ], ['items.required' => __('Tick at least one question.')]);

        $items = $this->bank->forOffering($offering)->whereIn('id', $data['items'])->orderBy('id')->get();
        $added = $this->bank->addToAssessment($assessment, $items);

        return redirect()->route('school.assessments.show', $assessment)
            ->with('status', trans_choice(':count question added from the bank.|:count questions added from the bank.', $added, ['count' => $added]));
    }

    public function draw(Request $request, Assessment $assessment): RedirectResponse
    {
        $offering = $this->offering($assessment);
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:'.QuestionBank::MAX_DRAW],
            'topic' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['nullable', Rule::in(QuestionBankItem::DIFFICULTIES)],
        ]);

        $added = $this->bank->draw($assessment, $offering, (int) $data['count'], $data['topic'] ?? null, $data['difficulty'] ?? null);

        if ($added === 0) {
            return back()->withErrors(['count' => __('No more bank questions match. Try another topic or add questions to the bank.')]);
        }

        return redirect()->route('school.assessments.show', $assessment)
            ->with('status', trans_choice(':count question added from the bank.|:count questions added from the bank.', $added, ['count' => $added]));
    }

    /**
     * Keep one quiz question, or all of them, in the bank.
     */
    public function keep(Request $request, Assessment $assessment): RedirectResponse
    {
        $offering = $this->offering($assessment);
        $data = $request->validate([
            'question_id' => ['nullable', 'integer'],
            'topic' => ['nullable', 'string', 'max:120'],
        ]);

        $questions = $assessment->questions()
            ->when($data['question_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->get();
        abort_if($questions->isEmpty(), 404);

        $saved = 0;
        foreach ($questions as $question) {
            /** @var AssessmentQuestion $question */
            [, $created] = $this->bank->fromQuestion($question, $offering, $request->user(), $data['topic'] ?? null);
            $saved += (int) $created;
        }

        return back()->with('status', $saved > 0
            ? trans_choice(':count question saved to the bank.|:count questions saved to the bank.', $saved, ['count' => $saved])
            : __('These questions are already in the bank.'));
    }

    private function offering(Assessment $assessment): ClassOffering
    {
        $offering = $assessment->offering->loadMissing(['subject', 'section.grade']);
        $this->authorize('manageAssessments', $offering);
        abort_unless($assessment->isOnline(), 404);

        return $offering;
    }

    private function ensureAccess(): void
    {
        abort_unless(Gate::any(self::PERMISSIONS), 403);
    }

    private function ensureCanChange(QuestionBankItem $item): void
    {
        $this->ensureAccess();
        abort_unless(Gate::allows('results.approve') || $item->created_by === auth()->id(), 403);
    }

    /**
     * @return array{subject_id: int|null, grade_id: int|null, topic: string|null, type: string|null, difficulty: string|null, q: string|null, mine: bool}
     */
    private function filters(Request $request): array
    {
        $type = $request->string('type')->toString();
        $difficulty = $request->string('difficulty')->toString();

        return [
            'subject_id' => $request->integer('subject_id') ?: null,
            'grade_id' => $request->integer('grade_id') ?: null,
            'topic' => $request->string('topic')->trim()->toString() ?: null,
            'type' => QuestionType::tryFrom($type)?->value,
            'difficulty' => in_array($difficulty, QuestionBankItem::DIFFICULTIES, true) ? $difficulty : null,
            'q' => $request->string('q')->trim()->limit(100, '')->toString() ?: null,
            'mine' => $request->boolean('mine'),
        ];
    }

    /**
     * @param  Builder<QuestionBankItem>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<QuestionBankItem>
     */
    private function filtered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['subject_id'], fn ($q, $id) => $q->where('subject_id', $id))
            ->when($filters['grade_id'], fn ($q, $id) => $q->where('grade_id', $id))
            ->when($filters['topic'], fn ($q, $topic) => $q->where('topic', $topic))
            ->when($filters['type'], fn ($q, $type) => $q->where('question_type', $type))
            ->when($filters['difficulty'], fn ($q, $d) => $q->where('difficulty', $d))
            ->when($filters['q'], fn ($q, $text) => $q->where('question_text', 'like', '%'.addcslashes($text, '%_\\').'%'))
            ->when($filters['mine'], fn ($q) => $q->where('created_by', auth()->id()));
    }

    private function form(QuestionBankItem $item): View
    {
        return view('school.question-bank.form', [
            'item' => $item,
            'subjects' => Subject::orderBy('name')->get(),
            'grades' => Grade::orderBy('sequence')->get(),
            'topics' => $this->bank->topics(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        return $request->validate([
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'grade_id' => ['nullable', 'integer', Rule::exists('grades', 'id')->where('school_id', $schoolId)],
            'topic' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['nullable', Rule::in(QuestionBankItem::DIFFICULTIES)],
            'question_type' => ['required', Rule::enum(QuestionType::class)],
            'question_text' => ['required', 'string', 'max:5000'],
            'points' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct' => ['nullable', 'string', 'max:10'],
            'accepted' => ['nullable', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
