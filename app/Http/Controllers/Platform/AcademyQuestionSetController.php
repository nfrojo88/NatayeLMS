<?php

namespace App\Http\Controllers\Platform;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyQuestion;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Practice;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Nataye admin: practice question sets, mock exams and past papers (Decision #113).
 */
class AcademyQuestionSetController extends Controller
{
    public function __construct(private readonly Practice $practice) {}

    public function index(): View
    {
        return view('platform.academy.sets', [
            'sets' => AcademyQuestionSet::withCount(['questions', 'attempts'])->orderBy('exam_level')->orderBy('subject')->orderBy('kind')->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $set = AcademyQuestionSet::create($this->setData($request) + ['created_by_user_id' => $request->user()->id]);

        return redirect()->route('platform.academy.sets.show', $set)->with('status', __('Question set created. Add its questions, then publish it.'));
    }

    public function show(AcademyQuestionSet $set): View
    {
        return view('platform.academy.set', ['set' => $set, 'questions' => $set->questions()->get()]);
    }

    public function update(Request $request, AcademyQuestionSet $set): RedirectResponse
    {
        $data = $this->setData($request) + ['is_published' => $request->boolean('is_published')];
        if ($data['is_published'] && ! $set->questions()->exists()) {
            throw ValidationException::withMessages(['is_published' => __('Add at least one question before publishing.')]);
        }
        $set->update($data);

        return back()->with('status', __('Question set saved.'));
    }

    public function destroy(AcademyQuestionSet $set): RedirectResponse
    {
        if ($set->is_published) {
            throw ValidationException::withMessages(['is_published' => __('Unpublish the set before deleting it.')]);
        }
        $set->delete();

        return redirect()->route('platform.academy.sets.index')->with('status', __('Question set deleted.'));
    }

    public function storeQuestion(Request $request, AcademyQuestionSet $set): RedirectResponse
    {
        $set->questions()->create($this->questionData($request) + ['sequence' => (int) $set->questions()->max('sequence') + 1]);

        return back()->with('status', __('Question added.'));
    }

    public function import(Request $request, AcademyQuestionSet $set): RedirectResponse
    {
        $data = $request->validate(['questions' => ['required', 'string', 'max:200000']]);
        $count = $this->practice->import($set, $data['questions']);

        return back()->with('status', trans_choice('{1} :count question added.|[2,*] :count questions added.', $count));
    }

    public function editQuestion(AcademyQuestion $question): View
    {
        return view('platform.academy.question', ['question' => $question->load('set')]);
    }

    public function updateQuestion(Request $request, AcademyQuestion $question): RedirectResponse
    {
        $data = $this->questionData($request);
        $sequence = $request->validate(['sequence' => ['required', 'integer', 'min:1', 'max:999']])['sequence'];
        $question->update($data + ['sequence' => $sequence]);

        return redirect()->route('platform.academy.sets.show', $question->academy_question_set_id)->with('status', __('Question saved.'));
    }

    public function destroyQuestion(AcademyQuestion $question): RedirectResponse
    {
        $set = $question->set;
        if ($set->is_published && $set->questions()->count() === 1) {
            throw ValidationException::withMessages(['question' => __('A published set needs at least one question.')]);
        }
        $question->delete();

        return redirect()->route('platform.academy.sets.show', $set)->with('status', __('Question deleted.'));
    }

    /** @return array<string, mixed> */
    private function setData(Request $request): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(SetKind::class)],
            'exam_level' => ['required', Rule::enum(ExamLevel::class)],
            'subject' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'string', 'max:20'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ]);
        $kind = SetKind::from($data['kind']);
        if ($kind->isTimed() && empty($data['duration_minutes'])) {
            throw ValidationException::withMessages(['duration_minutes' => __('Timed exams need a time limit.')]);
        }
        if ($kind === SetKind::PastPaper && blank($data['year'] ?? null)) {
            throw ValidationException::withMessages(['year' => __('Say which year the paper is from, for example 2015 E.C.')]);
        }

        return [
            'subject' => trim($data['subject']),
            'duration_minutes' => $kind->isTimed() ? $data['duration_minutes'] : null,
            'is_free' => $request->boolean('is_free'),
        ] + $data;
    }

    /** @return array<string, mixed> */
    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'options' => ['required', 'array', 'min:2', 'max:5'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct_option' => ['required', 'integer', 'min:0', 'max:4'],
            'explanation' => ['nullable', 'string', 'max:5000'],
        ], ['correct_option.required' => __('Choose the right answer.')]);
        $options = array_values(array_filter(array_map(fn ($o) => trim((string) $o), $data['options']), fn ($o) => $o !== ''));
        if (count($options) < 2) {
            throw ValidationException::withMessages(['options' => __('Write at least two answers.')]);
        }
        if (trim((string) ($data['options'][$data['correct_option']] ?? '')) === '') {
            throw ValidationException::withMessages(['correct_option' => __('The right answer must be one of the answers you wrote.')]);
        }
        // Blank boxes are dropped, so find where the chosen answer ended up.
        $correct = array_search(trim((string) $data['options'][$data['correct_option']]), $options, true);

        return ['body' => trim($data['body']), 'options' => $options, 'correct_option' => (int) $correct, 'explanation' => $data['explanation'] ?? null];
    }
}
