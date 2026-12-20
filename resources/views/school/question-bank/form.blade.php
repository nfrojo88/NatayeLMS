@php
    use App\Domains\Assessments\Enums\QuestionType;
    use App\Domains\Assessments\Models\QuestionBankItem;
    $editing = $item->exists;
    $options = array_pad($item->question_type === QuestionType::MultipleChoice ? $item->options() : [], 4, '');
    $key = $item->answer_key_json ?? [];
    $correct = old('correct', match ($item->question_type) {
        QuestionType::MultipleChoice => isset($key['correct']) ? (string) $key['correct'] : null,
        QuestionType::TrueFalse => isset($key['correct']) ? ($key['correct'] ? 'true' : 'false') : null,
        default => null,
    });
@endphp
<x-layouts.app :title="$editing ? __('Edit bank question') : __('Add a question to the bank')" :subtitle="__('Questions in the bank can be added to any online quiz for the same subject. Changing a question here does not change quizzes that already use it.')">
    <p class="mb-4 text-sm"><a href="{{ route('school.question-bank.index') }}" class="text-indigo-700 hover:underline">← {{ __('Question bank') }}</a></p>

    <x-panel>
        <form method="POST" action="{{ $editing ? route('school.question-bank.update', $item) : route('school.question-bank.store') }}" class="space-y-4">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid gap-3 sm:grid-cols-4">
                <x-select :label="__('Subject')" name="subject_id" required :placeholder="__('Choose…')">
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((int) old('subject_id', $item->subject_id) === $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </x-select>
                <x-select :label="__('Grade')" name="grade_id" :placeholder="__('Any grade')">
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}" @selected((int) old('grade_id', $item->grade_id) === $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Topic')" name="topic" :value="$item->topic" list="bank-topics" maxlength="120" :hint="__('For example: Fractions')" />
                <datalist id="bank-topics">
                    @foreach ($topics as $topic)<option value="{{ $topic }}"></option>@endforeach
                </datalist>
                <x-select :label="__('Difficulty')" name="difficulty" :placeholder="__('Not set')">
                    @foreach (QuestionBankItem::DIFFICULTIES as $difficulty)
                        <option value="{{ $difficulty }}" @selected(old('difficulty', $item->difficulty) === $difficulty)>{{ QuestionBankItem::difficultyLabel($difficulty) }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="grid gap-3 sm:grid-cols-4">
                <x-select :label="__('Type')" name="question_type" required>
                    @foreach (QuestionType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('question_type', $item->question_type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Points')" name="points" type="number" step="0.5" min="0.5" max="100" :value="(float) $item->points" required />
            </div>
            <x-textarea :label="__('Question')" name="question_text" rows="3" :value="$item->question_text" required />
            <fieldset class="rounded-xl border border-slate-200 p-3 text-sm">
                <legend class="px-1 text-slate-600">{{ __('Multiple choice: options, tick the correct one') }}</legend>
                @foreach ($options as $i => $option)
                    <label class="mb-1 flex items-center gap-2">
                        <input type="radio" name="correct" value="{{ $i }}" @checked($correct === (string) $i)>
                        <input type="text" name="options[{{ $i }}]" value="{{ old("options.$i", $option) }}" placeholder="{{ __('Option :letter', ['letter' => chr(65 + $i)]) }}" class="input w-full px-2 py-1">
                    </label>
                @endforeach
                @error('options') <span class="block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                @error('correct') <span class="block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
            </fieldset>
            <fieldset class="rounded-xl border border-slate-200 p-3 text-sm">
                <legend class="px-1 text-slate-600">{{ __('True / false: correct answer') }}</legend>
                <label class="mr-4"><input type="radio" name="correct" value="true" @checked($correct === 'true')> {{ __('True') }}</label>
                <label><input type="radio" name="correct" value="false" @checked($correct === 'false')> {{ __('False') }}</label>
            </fieldset>
            <x-field :label="__('Short answer: accepted answers, separated by |')" name="accepted" :value="implode(' | ', $key['accepted'] ?? [])" :placeholder="__('photosynthesis | photo-synthesis')" />
            <x-textarea :label="__('Explanation shown after marks are released (optional)')" name="explanation" rows="2" :value="$item->explanation" />
            <div class="flex items-center gap-3">
                <x-button>{{ $editing ? __('Save changes') : __('Save to the bank') }}</x-button>
                <a href="{{ route('school.question-bank.index') }}" class="text-sm text-slate-600 hover:underline">{{ __('Cancel') }}</a>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
