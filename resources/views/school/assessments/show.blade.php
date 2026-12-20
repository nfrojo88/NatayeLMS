@php
    use App\Domains\Assessments\Enums\AssessmentStatus;
    use App\Domains\Assessments\Enums\QuestionType;
    $isDraft = $assessment->status === AssessmentStatus::Draft;
    $final = $assessment->status->isFinal();
@endphp
<x-layouts.app :title="$assessment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->label() }}</a>
        <x-badge :color="$assessment->status->color()">{{ $assessment->status->label() }}</x-badge>
        <span>{{ $assessment->assessment_type->label() }} · {{ $assessment->delivery->label() }}</span>
        <span>{{ $assessment->term->name }}</span>
        <span>{{ __('Out of :max', ['max' => (float) $assessment->max_score]) }}</span>
        <span>{{ __('Weight :weight', ['weight' => (float) $assessment->weight]) }}</span>
        @if ($assessment->scheduled_at)<span>{{ $assessment->isOnline() ? __('Opens') : __('Date') }} {{ $school->local($assessment->scheduled_at) }}</span>@endif
        @if ($assessment->closes_at)<span>{{ __('Closes :date', ['date' => $school->local($assessment->closes_at)]) }}</span>@endif
        @if ($assessment->time_limit_minutes)<span>{{ __(':count minutes', ['count' => $assessment->time_limit_minutes]) }}</span>@endif
        @if ($assessment->isOnline() && $assessment->shuffle_questions)<span>{{ __('Shuffled order') }}</span>@endif
        <a href="{{ route('school.classes.results', [$offering, 'term_id' => $assessment->term_id]) }}" class="text-indigo-700 hover:underline">{{ __('Gradebook') }}</a>
    </div>

    @if ($sameDay->isNotEmpty())
        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ trans_choice('{1} :section has another test that day: :tests.|[2,*] :section has :count other tests that day: :tests.', $sameDay->count(), [
                'section' => $offering->section->label(), 'count' => $sameDay->count(),
                'tests' => $sameDay->map(fn ($a) => $a->offering->subject->name.' · '.$a->title)->implode('; '),
            ]) }}
            <a href="{{ route('school.academics.sections.tests', $offering->section) }}" class="font-medium underline">{{ __('Test schedule') }}</a>
        </p>
    @endif
    @if ($isDraft && $assessment->scheduled_at && ! $assessment->isOnline())
        <p class="mb-4 text-sm text-slate-600">{{ __('Students and parents see the date once you schedule this test.') }}</p>
    @endif

    @if ($locked)
        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('Results for this term are approved, so these marks are locked. Corrections need a reason and are recorded.') }}</p>
    @endif

    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ route('school.assessments.print', $assessment) }}" class="btn btn-secondary">{{ __('Print mark sheet') }}</a>
        @unless ($final)
            <a href="{{ route('school.assessments.edit', $assessment) }}" class="btn btn-secondary">{{ __('Edit details') }}</a>
        @endunless
        @foreach ($next as $target)
            <form method="POST" action="{{ route('school.assessments.status', $assessment) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $target->value }}">
                @php($label = [
                    'scheduled' => $isDraft ? ($assessment->isOnline() ? __('Schedule quiz') : __('Schedule')) : __('Reopen'),
                    'draft' => __('Back to draft'),
                    'completed' => $final ? __('Reopen marks') : ($assessment->isOnline() ? __('Close quiz') : __('Mark as completed')),
                    'graded' => __('Finalise marks'),
                    'published' => __('Release marks to students'),
                ][$target->value])
                <button class="rounded-xl {{ in_array($target->value, ['draft', 'completed', 'scheduled']) && ! $isDraft ? 'border border-slate-300 bg-surface hover:bg-slate-50' : 'bg-indigo-600 text-white hover:bg-indigo-800' }} px-4 py-2 text-sm">{{ $label }}</button>
            </form>
        @endforeach
    </div>

    @if ($assessment->isOnline())
        <x-panel :title="__('Questions (:count)', ['count' => $assessment->questions->count()])" class="mb-6">
            <ol class="mb-4 list-decimal space-y-3 pl-5 text-sm">
                @forelse ($assessment->questions as $question)
                    <li>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-medium">{{ $question->question_text }} <span class="font-normal text-slate-500">({{ (float) $question->points }} pt · {{ $question->question_type->label() }})</span>
                                    @if ($question->bank_item_id) <x-badge color="indigo">{{ __('From the bank') }}</x-badge> @endif</p>
                                @if ($question->question_type === QuestionType::MultipleChoice)
                                    <ul class="mt-1 text-slate-600">
                                        @foreach ($question->options() as $i => $option)
                                            <li>{{ chr(65 + $i) }}. {{ $option }} @if (($question->answer_key_json['correct'] ?? null) === $i) <x-badge color="green">{{ __('correct') }}</x-badge> @endif</li>
                                        @endforeach
                                    </ul>
                                @elseif ($question->question_type === QuestionType::TrueFalse)
                                    <p class="text-slate-600">{{ __('Answer:') }} {{ ($question->answer_key_json['correct'] ?? false) ? __('True') : __('False') }}</p>
                                @else
                                    <p class="text-slate-600">{{ __('Accepted:') }} {{ implode(' | ', $question->answer_key_json['accepted'] ?? []) ?: __('marked by hand') }}</p>
                                @endif
                                @if (filled($question->explanation))
                                    <p class="mt-1 text-slate-500">{{ __('Why') }}: {{ $question->explanation }}</p>
                                @endif
                                @if ($stat = $questionStats->get($question->id))
                                    @php($pct = (int) round($stat['full'] * 100 / max(1, $stat['marked'])))
                                    <p class="mt-1 text-xs {{ $pct < 50 ? 'font-medium text-red-700' : 'text-slate-500' }}">
                                        {{ __(':full of :marked students answered correctly (:percent%)', ['full' => $stat['full'], 'marked' => $stat['marked'], 'percent' => $pct]) }}
                                        @if ($pct < 50) · {{ __('worth going over in class') }} @endif
                                    </p>
                                @endif
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                @unless ($question->bank_item_id)
                                    <form method="POST" action="{{ route('school.assessments.bank.keep', $assessment) }}">
                                        @csrf
                                        <input type="hidden" name="question_id" value="{{ $question->id }}">
                                        <button class="text-xs text-indigo-700 hover:underline">{{ __('Save to the bank') }}</button>
                                    </form>
                                @endunless
                                @if ($isDraft)
                                    <form method="POST" action="{{ route('school.assessments.questions.destroy', [$assessment, $question]) }}">
                                        @csrf @method('DELETE')
                                        <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </li>
                @empty
                    <p class="text-slate-500">{{ __('No questions yet.') }}</p>
                @endforelse
            </ol>

            <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
                @if ($isDraft)
                    <x-button size="sm" :href="route('school.assessments.bank', $assessment)">{{ __('Add from the question bank') }}</x-button>
                @endif
                @if ($assessment->questions->contains(fn ($q) => ! $q->bank_item_id))
                    <form method="POST" action="{{ route('school.assessments.bank.keep', $assessment) }}">
                        @csrf
                        <x-button size="sm" variant="secondary">{{ __('Save all to the bank') }}</x-button>
                    </form>
                @endif
            </div>

            @if ($isDraft)
                <form method="POST" action="{{ route('school.assessments.questions.store', $assessment) }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <h3 class="text-sm font-semibold">{{ __('Add a question') }}</h3>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-select :label="__('Type')" name="question_type" required>
                            @foreach (QuestionType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('question_type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-field :label="__('Points')" name="points" type="number" step="0.5" min="0.5" value="1" required />
                    </div>
                    <x-textarea :label="__('Question')" name="question_text" rows="2" required />
                    <fieldset class="rounded-xl border border-slate-200 p-3 text-sm">
                        <legend class="px-1 text-slate-600">{{ __('Multiple choice: options, tick the correct one') }}</legend>
                        @for ($i = 0; $i < 4; $i++)
                            <label class="mb-1 flex items-center gap-2">
                                <input type="radio" name="correct" value="{{ $i }}" @checked(old('correct') === (string) $i)>
                                <input type="text" name="options[{{ $i }}]" value="{{ old("options.$i") }}" placeholder="{{ __('Option :letter', ['letter' => chr(65 + $i)]) }}" class="input w-full px-2 py-1">
                            </label>
                        @endfor
                    </fieldset>
                    <fieldset class="rounded-xl border border-slate-200 p-3 text-sm">
                        <legend class="px-1 text-slate-600">{{ __('True / false: correct answer') }}</legend>
                        <label class="mr-4"><input type="radio" name="correct" value="true"> {{ __('True') }}</label>
                        <label><input type="radio" name="correct" value="false"> {{ __('False') }}</label>
                    </fieldset>
                    <x-field :label="__('Short answer: accepted answers, separated by |')" name="accepted" :placeholder="__('photosynthesis | photo-synthesis')" />
                    <x-textarea :label="__('Explanation shown after marks are released (optional)')" name="explanation" rows="2" />
                    <x-button>{{ __('Add question') }}</x-button>
                </form>
            @endif
        </x-panel>

        @if ($toMark->isNotEmpty())
            <x-panel :title="__('Answers to mark (:count)', ['count' => $toMark->count()])" class="mb-6">
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($toMark as $answer)
                        <li class="py-3">
                            <p class="text-slate-500">{{ $answer->attempt->student->fullName() }} · {{ $answer->question->question_text }}</p>
                            <p class="my-1 whitespace-pre-line">{{ $answer->display($answer->question) }}</p>
                            <form method="POST" action="{{ route('school.answers.mark', $answer) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <input type="number" name="score" step="0.5" min="0" max="{{ (float) $answer->question->points }}" class="input w-20 px-2 py-1" aria-label="{{ __('Score') }}" required>
                                <span class="text-slate-500">/ {{ (float) $answer->question->points }}</span>
                                <input type="text" name="feedback" placeholder="{{ __('Feedback (optional)') }}" class="input w-64 px-2 py-1" aria-label="{{ __('Feedback') }}">
                                <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif
    @endif

    <x-panel :title="__('Marks')">
        @if ($students->isEmpty())
            <p class="text-sm text-slate-500">{{ __('No students are enrolled in this class.') }}</p>
        @else
            <form method="POST" action="{{ route('school.assessments.marks', $assessment) }}">
                @csrf @method('PUT')
                <x-table :headers="[__('Student'), $assessment->isOnline() ? __('Quiz') : '', __('Score / :max', ['max' => (float) $assessment->max_score]), __('Absent'), __('Remark')]">
                    @foreach ($students as $student)
                        @php($mark = $marks->get($student->id))
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $student->fullName() }}</td>
                            <td class="px-4 py-2 text-slate-500">{{ $assessment->isOnline() ? ($attempts->get($student->id)?->status->label() ?? __('Not started')) : '' }}</td>
                            <td class="px-4 py-2">
                                <input type="number" name="marks[{{ $student->id }}][score]" step="0.25" min="0" max="{{ (float) $assessment->max_score }}"
                                       value="{{ old("marks.{$student->id}.score", $mark && ! $mark->is_absent && $mark->score !== null ? (float) $mark->score : '') }}"
                                       aria-label="{{ __('Score for :name', ['name' => $student->fullName()]) }}" class="w-24 input px-2 py-1" @disabled($final || $locked)>
                                @error("marks.{$student->id}.score") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-4 py-2"><input type="checkbox" name="marks[{{ $student->id }}][absent]" value="1" @checked($mark?->is_absent) aria-label="{{ __('Absent') }}" @disabled($final || $locked)></td>
                            <td class="px-4 py-2"><input type="text" name="marks[{{ $student->id }}][remark]" value="{{ $mark?->remark }}" maxlength="255" aria-label="{{ __('Remark') }}" class="input w-full px-2 py-1" @disabled($final || $locked)></td>
                        </tr>
                    @endforeach
                </x-table>
                @unless ($final || $locked)
                    <div class="mt-4"><x-button>{{ __('Save marks') }}</x-button></div>
                @endunless
            </form>
        @endif
    </x-panel>

    @if ($final)
        @can('results.approve')
            <x-panel :title="__('Correct a mark')" class="mt-6 max-w-2xl">
                <p class="mb-3 text-sm text-slate-600">{{ __('Changes to final marks are recorded in the audit log, and any calculated result is updated.') }}</p>
                <form method="POST" action="{{ route('school.assessments.correct', $assessment) }}" class="space-y-3">
                    @csrf
                    <x-select :label="__('Student')" name="student_id" required>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->fullName() }}</option>
                        @endforeach
                    </x-select>
                    <div class="flex flex-wrap items-end gap-4">
                        <x-field :label="__('New score')" name="score" type="number" step="0.25" min="0" :max="(float) $assessment->max_score" />
                        <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="absent" value="1"> {{ __('Absent') }}</label>
                    </div>
                    <x-field :label="__('Reason')" name="reason" maxlength="500" required />
                    <x-button>{{ __('Correct mark') }}</x-button>
                </form>
            </x-panel>
        @endcan
    @endif
</x-layouts.app>
