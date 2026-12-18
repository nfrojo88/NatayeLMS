<x-layouts.app :title="$attempt->set->title" :subtitle="__('Your result')">
    <p class="mb-4 text-sm"><a href="{{ route('academy.practice.show', $attempt->set) }}" class="text-indigo-700 hover:underline">← {{ $attempt->set->title }}</a></p>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-5 text-center">
            <p class="text-sm text-slate-500">{{ __('Score') }}</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $attempt->score }}/{{ $attempt->total }}</p>
        </div>
        <div class="card p-5 text-center">
            <p class="text-sm text-slate-500">{{ __('Percent') }}</p>
            <p @class(['mt-1 text-3xl font-bold', 'text-green-700' => $attempt->percent() >= 50, 'text-red-700' => $attempt->percent() < 50])>{{ $attempt->percent() }}%</p>
        </div>
        <div class="card p-5 text-center">
            <p class="text-sm text-slate-500">{{ __('Time taken') }}</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ __(':count min', ['count' => max(1, (int) ceil($attempt->started_at->diffInSeconds($attempt->submitted_at) / 60))]) }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('academy.practice.start', $attempt->set) }}" class="mb-6">
        @csrf
        <x-button variant="secondary">{{ __('Try again') }}</x-button>
    </form>

    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Every question') }}</h2>
    <div class="max-w-3xl space-y-4">
        @foreach ($questions as $question)
            @php($answer = $answers->get($question->id))
            <article class="card p-5">
                <p class="mb-2 flex items-center gap-2 text-sm font-semibold">
                    <span class="text-slate-500">{{ $loop->iteration }}.</span>
                    @if ($answer?->is_correct) <x-badge color="green">{{ __('Right') }}</x-badge> @else <x-badge color="red">{{ __('Wrong') }}</x-badge> @endif
                </p>
                @include('academy.practice._explained', ['question' => $question, 'chosen' => $answer?->chosen_option])
            </article>
        @endforeach
    </div>
</x-layouts.app>
