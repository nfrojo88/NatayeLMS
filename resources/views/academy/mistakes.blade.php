<x-layouts.app :title="__('My mistakes')" :subtitle="__('Questions you got wrong. Answer one right and it leaves the list.')">
    <p class="mb-4 text-sm"><a href="{{ route('academy.progress') }}" class="font-medium text-indigo-700 hover:underline">← {{ __('My progress') }}</a></p>

    @if ($checked && $checkedQuestion)
        <div class="mb-6 max-w-3xl">
            <div @class(['mb-3 rounded-xl px-4 py-3 text-sm font-semibold', 'bg-green-50 text-green-900' => $checked['correct'], 'bg-red-50 text-red-900' => ! $checked['correct']]) role="status">
                {{ $checked['correct'] ? __('Correct! That question is cleared from your list.') : __('Not quite. The right answer is :letter.', ['letter' => \App\Domains\Academy\Models\AcademyQuestion::letter($checkedQuestion->correct_option)]) }}
            </div>
            <div class="card p-5">
                <p class="mb-2 text-xs text-slate-500">{{ $checkedQuestion->set->title }}</p>
                @include('academy.practice._explained', ['question' => $checkedQuestion, 'chosen' => $checked['chosen']])
            </div>
        </div>
    @endif

    @if ($total === 0)
        <x-empty-state icon="check-badge" :title="__('No mistakes to review')">
            {{ __('When you get a practice question wrong it shows here, so you can try it again.') }}
            <div class="mt-4"><a href="{{ route('academy.practice.index') }}" class="btn btn-primary btn-sm">{{ __('Exam practice') }}</a></div>
        </x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-600">
            {{ trans_choice('{1} :count question to try again.|[2,*] :count questions to try again.', $total) }}
            @if ($total > $mistakes->count()) {{ __('Showing the latest :count.', ['count' => $mistakes->count()]) }} @endif
        </p>
        <div class="max-w-3xl space-y-4">
            @foreach ($mistakes as $question)
                <article id="q{{ $question->id }}" class="card p-5">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <x-badge color="indigo">{{ $question->set->exam_level->shortLabel() }}</x-badge>
                        <x-badge>{{ $question->set->subject }}</x-badge>
                        <span>{{ $question->set->title }}</span>
                    </div>
                    <div class="text-slate-900 [&_p]:mb-2">{{ $question->bodyHtml() }}</div>
                    @if ($locked->contains($question->id))
                        <p class="mt-3 text-sm text-slate-500">🔒 {{ __('Subscribe to try this question again.') }} <a href="{{ route('academy.subscribe') }}" class="font-medium text-indigo-700 hover:underline">{{ __('Subscribe') }}</a></p>
                    @else
                        <form method="POST" action="{{ route('academy.mistakes.retry', $question) }}">
                            @csrf
                            @include('academy.practice._options', ['question' => $question, 'name' => 'chosen', 'required' => true])
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $question->last_chosen === null ? __('Last time you did not answer.') : __('Last time you chose :letter.', ['letter' => \App\Domains\Academy\Models\AcademyQuestion::letter($question->last_chosen)]) }}
                            </p>
                            <div class="mt-3 flex justify-end"><x-button>{{ __('Check my answer') }}</x-button></div>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
