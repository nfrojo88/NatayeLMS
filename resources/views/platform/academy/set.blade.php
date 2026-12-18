<x-layouts.app :title="$set->title" :subtitle="$set->kind->label().' · '.$set->exam_level->label().' · '.$set->subject">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.sets.index') }}" class="text-indigo-700 hover:underline">← {{ __('Exam practice') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ trans_choice('{0} No questions yet|{1} :count question|[2,*] :count questions', $questions->count()) }}</h2>
                @error('question') <p class="mb-2 text-sm text-red-700">{{ $message }}</p> @enderror
                <ol class="space-y-2">
                    @foreach ($questions as $question)
                        <li class="card p-4 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex-1">
                                    <p class="font-medium text-slate-900">{{ $question->sequence }}. {{ \Illuminate\Support\Str::limit($question->body, 160) }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        @foreach ($question->options as $i => $option)
                                            <span @class(['font-semibold text-green-700' => $i === $question->correct_option])>{{ \App\Domains\Academy\Models\AcademyQuestion::letter($i) }}. {{ \Illuminate\Support\Str::limit($option, 40) }}</span>@if (! $loop->last) · @endif
                                        @endforeach
                                    </p>
                                </div>
                                <a href="{{ route('platform.academy.questions.edit', $question) }}" class="text-xs text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <x-panel :title="__('Paste many questions')">
                <form method="POST" action="{{ route('platform.academy.questions.import', $set) }}" class="space-y-4">
                    @csrf
                    <x-textarea :label="__('Questions')" name="questions" rows="12" required :hint="__('Leave a blank line between questions. Write the answers as A. B. C. D., then “Answer: B” and, if you like, “Explanation: …”.')"
                        :placeholder="implode(PHP_EOL, ['1. What is 2 + 3?', 'A. 4', 'B. 5', 'C. 6', 'D. 7', 'Answer: B', 'Explanation: 2 + 3 = 5.', '', '2. …'])" />
                    <x-button>{{ __('Add these questions') }}</x-button>
                </form>
            </x-panel>

            <x-panel :title="__('Add one question')">
                <form method="POST" action="{{ route('platform.academy.questions.store', $set) }}" class="space-y-4">
                    @csrf
                    @include('platform.academy.question-fields', ['question' => null])
                    <x-button>{{ __('Add question') }}</x-button>
                </form>
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Set details')">
                <form method="POST" action="{{ route('platform.academy.sets.update', $set) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('platform.academy.set-fields', ['set' => $set])
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $set->is_published))>
                        {{ __('Published: students can practise it') }}
                    </label>
                    @error('is_published') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    <x-button>{{ __('Save set') }}</x-button>
                </form>
            </x-panel>
            @unless ($set->is_published)
                <form method="POST" action="{{ route('platform.academy.sets.destroy', $set) }}" data-confirm="{{ __('Delete this set and all its questions?') }}">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger" size="sm">{{ __('Delete set') }}</x-button>
                </form>
            @endunless
        </div>
    </div>
</x-layouts.app>
