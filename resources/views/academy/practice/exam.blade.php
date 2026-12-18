<x-layouts.app :title="$attempt->set->title" :subtitle="$attempt->set->exam_level->label().' · '.$attempt->set->subject.($attempt->set->year ? ' · '.$attempt->set->year : '')">
    <div class="sticky top-0 z-10 -mx-4 mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-surface/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-xl sm:border">
        <span class="text-sm text-slate-600">{{ trans_choice('{1} :count question|[2,*] :count questions', $questions->count()) }}</span>
        <span class="text-sm">{{ __('Time left') }}: <span class="font-mono text-lg font-bold tabular-nums" data-deadline="{{ $attempt->deadline_at?->toIso8601String() }}" data-form="exam-paper" role="timer" aria-live="off">{{ $attempt->deadline_at ? gmdate('H:i:s', max(0, now()->diffInSeconds($attempt->deadline_at, false))) : '' }}</span></span>
        <x-button form="exam-paper" data-confirm="{{ __('Hand in your paper? You cannot change your answers afterwards.') }}">{{ __('Hand in') }}</x-button>
    </div>

    <form method="POST" action="{{ route('academy.attempts.submit', $attempt) }}" id="exam-paper" class="max-w-3xl space-y-4">
        @csrf
        @foreach ($questions as $question)
            <fieldset class="card p-5">
                <legend class="sr-only">{{ __('Question :number', ['number' => $loop->iteration]) }}</legend>
                <div class="flex gap-3">
                    <span class="font-semibold text-slate-500">{{ $loop->iteration }}.</span>
                    <div class="flex-1">
                        <div class="text-slate-900 [&_p]:mb-2">{{ $question->bodyHtml() }}</div>
                        @include('academy.practice._options', ['question' => $question, 'name' => 'answers['.$question->id.']'])
                    </div>
                </div>
            </fieldset>
        @endforeach
        <div class="flex justify-end">
            <x-button data-confirm="{{ __('Hand in your paper? You cannot change your answers afterwards.') }}">{{ __('Hand in') }}</x-button>
        </div>
    </form>
</x-layouts.app>
