@php
    use App\Domains\Assessments\Enums\QuestionType;
    use App\Domains\Assessments\Models\QuestionBankItem;
    use App\Domains\Assessments\QuestionBank;
@endphp
<x-layouts.app :title="__('Add questions from the bank')" :subtitle="$assessment->title.' · '.$offering->subject->name.' · '.$offering->section->label()">
    <p class="mb-4 text-sm"><a href="{{ route('school.assessments.show', $assessment) }}" class="text-indigo-700 hover:underline">← {{ __('Back to the quiz') }}</a></p>

    @if ($available === 0)
        <x-empty-state :title="__('No :subject questions in the bank yet', ['subject' => $offering->subject->name])" icon="question"
            :action="route('school.question-bank.create', ['subject_id' => $offering->subject_id, 'grade_id' => $offering->grade_id])" :actionLabel="__('Add a question')">
            {{ __('Questions you or other teachers save to the bank for this subject will show here.') }}
        </x-empty-state>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6">
                <x-panel :title="__('Random questions')" :description="__('Let Nataye pick questions the quiz does not have yet. Good for a fresh quiz each term.')">
                    <form method="POST" action="{{ route('school.assessments.bank.draw', $assessment) }}" class="space-y-3 text-sm">
                        @csrf
                        <x-field :label="__('How many')" name="count" type="number" min="1" :max="QuestionBank::MAX_DRAW" value="5" required />
                        <x-select :label="__('Topic')" name="topic" :placeholder="__('Any topic')">
                            @foreach ($topics as $topic)<option value="{{ $topic }}">{{ $topic }}</option>@endforeach
                        </x-select>
                        <x-select :label="__('Difficulty')" name="difficulty" :placeholder="__('Any')">
                            @foreach (QuestionBankItem::DIFFICULTIES as $difficulty)
                                <option value="{{ $difficulty }}">{{ QuestionBankItem::difficultyLabel($difficulty) }}</option>
                            @endforeach
                        </x-select>
                        <x-button>{{ __('Add random questions') }}</x-button>
                    </form>
                </x-panel>
                <x-panel :title="__('Filter')">
                    <form method="GET" class="space-y-3 text-sm">
                        <x-select :label="__('Topic')" name="topic" :placeholder="__('All topics')">
                            @foreach ($topics as $topic)<option value="{{ $topic }}" @selected($filters['topic'] === $topic)>{{ $topic }}</option>@endforeach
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
                        <x-button variant="secondary">{{ __('Show') }}</x-button>
                    </form>
                </x-panel>
            </div>

            <div class="lg:col-span-2">
                <x-panel :title="__('Choose questions')">
                    <form method="POST" action="{{ route('school.assessments.bank.add', $assessment) }}">
                        @csrf
                        @error('items') <p class="mb-2 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                        <ul class="divide-y divide-slate-100">
                            @forelse ($items as $item)
                                @php($inQuiz = in_array($item->id, $have, true))
                                <li class="flex items-start gap-3 py-3 {{ $inQuiz ? 'opacity-60' : '' }}">
                                    <input type="checkbox" name="items[]" value="{{ $item->id }}" class="mt-1" @disabled($inQuiz) aria-label="{{ __('Add this question') }}">
                                    <div class="min-w-0">
                                        @include('school.question-bank._item', ['item' => $item, 'showSubject' => false])
                                        @if ($inQuiz) <x-badge color="green">{{ __('In this quiz') }}</x-badge> @endif
                                    </div>
                                </li>
                            @empty
                                <li class="py-3 text-sm text-slate-500">{{ __('No questions match.') }}</li>
                            @endforelse
                        </ul>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <x-button>{{ __('Add selected') }}</x-button>
                            {{ $items->links() }}
                        </div>
                    </form>
                </x-panel>
            </div>
        </div>
    @endif
</x-layouts.app>
