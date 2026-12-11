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
        <span>Out of {{ (float) $assessment->max_score }}</span>
        <span>Weight {{ (float) $assessment->weight }}</span>
        @if ($assessment->scheduled_at)<span>{{ $assessment->isOnline() ? 'Opens' : 'Date' }} {{ $school->local($assessment->scheduled_at) }}</span>@endif
        @if ($assessment->closes_at)<span>Closes {{ $school->local($assessment->closes_at) }}</span>@endif
        <a href="{{ route('school.classes.results', [$offering, 'term_id' => $assessment->term_id]) }}" class="text-indigo-700 hover:underline">Gradebook</a>
    </div>

    @if ($locked)
        <p class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Results for this term are approved, so these marks are locked. Corrections need a reason and are recorded.</p>
    @endif

    <div class="mb-6 flex flex-wrap gap-3">
        @unless ($final)
            <a href="{{ route('school.assessments.edit', $assessment) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Edit details</a>
        @endunless
        @foreach ($next as $target)
            <form method="POST" action="{{ route('school.assessments.status', $assessment) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $target->value }}">
                @php($label = [
                    'scheduled' => $isDraft ? ($assessment->isOnline() ? 'Schedule quiz' : 'Schedule') : 'Reopen',
                    'draft' => 'Back to draft',
                    'completed' => $final ? 'Reopen marks' : ($assessment->isOnline() ? 'Close quiz' : 'Mark as completed'),
                    'graded' => 'Finalise marks',
                    'published' => 'Release marks to students',
                ][$target->value])
                <button class="rounded-md {{ in_array($target->value, ['draft', 'completed', 'scheduled']) && ! $isDraft ? 'border border-slate-300 bg-white hover:bg-slate-50' : 'bg-indigo-600 text-white hover:bg-indigo-700' }} px-4 py-2 text-sm">{{ $label }}</button>
            </form>
        @endforeach
    </div>

    @if ($assessment->isOnline())
        <x-panel title="Questions ({{ $assessment->questions->count() }})" class="mb-6">
            <ol class="mb-4 list-decimal space-y-3 pl-5 text-sm">
                @forelse ($assessment->questions as $question)
                    <li>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-medium">{{ $question->question_text }} <span class="font-normal text-slate-500">({{ (float) $question->points }} pt · {{ $question->question_type->label() }})</span></p>
                                @if ($question->question_type === QuestionType::MultipleChoice)
                                    <ul class="mt-1 text-slate-600">
                                        @foreach ($question->options() as $i => $option)
                                            <li>{{ chr(65 + $i) }}. {{ $option }} @if (($question->answer_key_json['correct'] ?? null) === $i) <x-badge color="green">correct</x-badge> @endif</li>
                                        @endforeach
                                    </ul>
                                @elseif ($question->question_type === QuestionType::TrueFalse)
                                    <p class="text-slate-600">Answer: {{ ($question->answer_key_json['correct'] ?? false) ? 'True' : 'False' }}</p>
                                @else
                                    <p class="text-slate-600">Accepted: {{ implode(' | ', $question->answer_key_json['accepted'] ?? []) ?: 'marked by hand' }}</p>
                                @endif
                            </div>
                            @if ($isDraft)
                                <form method="POST" action="{{ route('school.assessments.questions.destroy', [$assessment, $question]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">Remove</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <p class="text-slate-500">No questions yet.</p>
                @endforelse
            </ol>

            @if ($isDraft)
                <form method="POST" action="{{ route('school.assessments.questions.store', $assessment) }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <h3 class="text-sm font-semibold">Add a question</h3>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-select label="Type" name="question_type" required>
                            @foreach (QuestionType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('question_type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-field label="Points" name="points" type="number" step="0.5" min="0.5" value="1" required />
                    </div>
                    <x-textarea label="Question" name="question_text" rows="2" required />
                    <fieldset class="rounded-md border border-slate-200 p-3 text-sm">
                        <legend class="px-1 text-slate-600">Multiple choice: options, tick the correct one</legend>
                        @for ($i = 0; $i < 4; $i++)
                            <label class="mb-1 flex items-center gap-2">
                                <input type="radio" name="correct" value="{{ $i }}" @checked(old('correct') === (string) $i)>
                                <input type="text" name="options[{{ $i }}]" value="{{ old("options.$i") }}" placeholder="Option {{ chr(65 + $i) }}" class="w-full rounded-md border border-slate-300 px-2 py-1">
                            </label>
                        @endfor
                    </fieldset>
                    <fieldset class="rounded-md border border-slate-200 p-3 text-sm">
                        <legend class="px-1 text-slate-600">True / false: correct answer</legend>
                        <label class="mr-4"><input type="radio" name="correct" value="true"> True</label>
                        <label><input type="radio" name="correct" value="false"> False</label>
                    </fieldset>
                    <x-field label="Short answer: accepted answers, separated by |" name="accepted" placeholder="photosynthesis | photo-synthesis" />
                    <x-button>Add question</x-button>
                </form>
            @endif
        </x-panel>

        @if ($toMark->isNotEmpty())
            <x-panel title="Answers to mark ({{ $toMark->count() }})" class="mb-6">
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($toMark as $answer)
                        <li class="py-3">
                            <p class="text-slate-500">{{ $answer->attempt->student->fullName() }} · {{ $answer->question->question_text }}</p>
                            <p class="my-1 whitespace-pre-line">{{ $answer->display($answer->question) }}</p>
                            <form method="POST" action="{{ route('school.answers.mark', $answer) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <input type="number" name="score" step="0.5" min="0" max="{{ (float) $answer->question->points }}" class="w-20 rounded-md border border-slate-300 px-2 py-1" aria-label="Score" required>
                                <span class="text-slate-500">/ {{ (float) $answer->question->points }}</span>
                                <input type="text" name="feedback" placeholder="Feedback (optional)" class="w-64 rounded-md border border-slate-300 px-2 py-1" aria-label="Feedback">
                                <button class="rounded-md bg-indigo-600 px-3 py-1 text-xs font-medium text-white hover:bg-indigo-700">Save</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif
    @endif

    <x-panel title="Marks">
        @if ($students->isEmpty())
            <p class="text-sm text-slate-500">No students are enrolled in this class.</p>
        @else
            <form method="POST" action="{{ route('school.assessments.marks', $assessment) }}">
                @csrf @method('PUT')
                <x-table :headers="['Student', $assessment->isOnline() ? 'Quiz' : '', 'Score / '.(float) $assessment->max_score, 'Absent', 'Remark']">
                    @foreach ($students as $student)
                        @php($mark = $marks->get($student->id))
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $student->fullName() }}</td>
                            <td class="px-4 py-2 text-slate-500">{{ $assessment->isOnline() ? ($attempts->get($student->id)?->status->label() ?? 'Not started') : '' }}</td>
                            <td class="px-4 py-2">
                                <input type="number" name="marks[{{ $student->id }}][score]" step="0.25" min="0" max="{{ (float) $assessment->max_score }}"
                                       value="{{ old("marks.{$student->id}.score", $mark && ! $mark->is_absent && $mark->score !== null ? (float) $mark->score : '') }}"
                                       aria-label="Score for {{ $student->fullName() }}" class="w-24 rounded-md border border-slate-300 px-2 py-1" @disabled($final || $locked)>
                                @error("marks.{$student->id}.score") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-4 py-2"><input type="checkbox" name="marks[{{ $student->id }}][absent]" value="1" @checked($mark?->is_absent) aria-label="Absent" @disabled($final || $locked)></td>
                            <td class="px-4 py-2"><input type="text" name="marks[{{ $student->id }}][remark]" value="{{ $mark?->remark }}" maxlength="255" aria-label="Remark" class="w-full rounded-md border border-slate-300 px-2 py-1" @disabled($final || $locked)></td>
                        </tr>
                    @endforeach
                </x-table>
                @unless ($final || $locked)
                    <div class="mt-4"><x-button>Save marks</x-button></div>
                @endunless
            </form>
        @endif
    </x-panel>

    @if ($final)
        @can('results.approve')
            <x-panel title="Correct a mark" class="mt-6 max-w-2xl">
                <p class="mb-3 text-sm text-slate-600">Changes to final marks are recorded in the audit log, and any calculated result is updated.</p>
                <form method="POST" action="{{ route('school.assessments.correct', $assessment) }}" class="space-y-3">
                    @csrf
                    <x-select label="Student" name="student_id" required>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->fullName() }}</option>
                        @endforeach
                    </x-select>
                    <div class="flex flex-wrap items-end gap-4">
                        <x-field label="New score" name="score" type="number" step="0.25" min="0" :max="(float) $assessment->max_score" />
                        <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="absent" value="1"> Absent</label>
                    </div>
                    <x-field label="Reason" name="reason" maxlength="500" required />
                    <x-button>Correct mark</x-button>
                </form>
            </x-panel>
        @endcan
    @endif
</x-layouts.app>
