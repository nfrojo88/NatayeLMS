@php
    use App\Domains\Assessments\Enums\QuestionType;
    use App\Domains\Assessments\Models\QuestionBankItem;
@endphp
<x-layouts.app :title="__('Question bank')" :subtitle="__('Questions the school keeps by subject, grade and topic. Add them to online quizzes in a few clicks and see which ones students find hard.')">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">{{ trans_choice(':count question in the bank|:count questions in the bank', $total, ['count' => $total]) }}</p>
        <x-button :href="route('school.question-bank.create', array_filter(['subject_id' => $filters['subject_id'], 'grade_id' => $filters['grade_id'], 'topic' => $filters['topic']]))">{{ __('Add a question') }}</x-button>
    </div>

    <x-panel class="mb-6">
        <form method="GET" class="grid gap-3 text-sm sm:grid-cols-3 lg:grid-cols-6">
            <x-select :label="__('Subject')" name="subject_id" :placeholder="__('All subjects')">
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected($filters['subject_id'] === $subject->id)>{{ $subject->name }}</option>
                @endforeach
            </x-select>
            <x-select :label="__('Grade')" name="grade_id" :placeholder="__('All grades')">
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}" @selected($filters['grade_id'] === $grade->id)>{{ $grade->name }}</option>
                @endforeach
            </x-select>
            <x-select :label="__('Topic')" name="topic" :placeholder="__('All topics')">
                @foreach ($topics as $topic)
                    <option value="{{ $topic }}" @selected($filters['topic'] === $topic)>{{ $topic }}</option>
                @endforeach
            </x-select>
            <x-select :label="__('Type')" name="type" :placeholder="__('All types')">
                @foreach (QuestionType::cases() as $type)
                    <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-select>
            <x-select :label="__('Difficulty')" name="difficulty" :placeholder="__('Any')">
                @foreach (QuestionBankItem::DIFFICULTIES as $difficulty)
                    <option value="{{ $difficulty }}" @selected($filters['difficulty'] === $difficulty)>{{ QuestionBankItem::difficultyLabel($difficulty) }}</option>
                @endforeach
            </x-select>
            <x-field :label="__('Search')" name="q" :value="$filters['q']" />
            <label class="flex items-center gap-2 sm:col-span-2"><input type="checkbox" name="mine" value="1" @checked($filters['mine'])> {{ __('Only questions I wrote') }}</label>
            <div class="flex items-end gap-3 sm:col-span-3 lg:col-span-4 lg:justify-end">
                <a href="{{ route('school.question-bank.index') }}" class="pb-2 text-slate-600 hover:underline">{{ __('Clear') }}</a>
                <x-button variant="secondary">{{ __('Show') }}</x-button>
            </div>
        </form>
    </x-panel>

    @if ($items->isEmpty())
        <x-empty-state :title="__('No questions found')" icon="question" :action="route('school.question-bank.create')" :actionLabel="__('Add a question')">
            {{ __('Write questions here, or keep the questions of an online quiz with "Save all to the bank" on the quiz page.') }}
        </x-empty-state>
    @else
        <x-panel>
            <ul class="divide-y divide-slate-100">
                @foreach ($items as $item)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div class="min-w-0">@include('school.question-bank._item', ['item' => $item])</div>
                        @if (Gate::allows('results.approve') || $item->created_by === auth()->id())
                            <div class="flex shrink-0 items-center gap-3 text-xs">
                                <a href="{{ route('school.question-bank.edit', $item) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('school.question-bank.destroy', $item) }}" data-confirm="{{ __('Remove this question from the bank? Quizzes that used it keep their copy.') }}">
                                    @csrf @method('DELETE')
                                    <button class="text-red-700 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $items->links() }}</div>
        </x-panel>
    @endif
</x-layouts.app>
