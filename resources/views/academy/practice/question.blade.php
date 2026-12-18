<x-layouts.app :title="$attempt->set->title" :subtitle="__('Question :position of :total', ['position' => $position, 'total' => $total])">
    <div class="max-w-3xl">
        @include('learn._progress', ['percent' => (int) round(($position - 1) * 100 / $total)])
        <p class="mt-2 text-xs text-slate-500">{{ __(':correct right out of :answered so far', ['correct' => $correct, 'answered' => $answered]) }}</p>

        <form method="POST" action="{{ route('academy.attempts.answer', $attempt) }}" class="card mt-4 p-6">
            @csrf
            <input type="hidden" name="question_id" value="{{ $question->id }}">
            <div class="text-slate-900 [&_p]:mb-2">{{ $question->bodyHtml() }}</div>
            @include('academy.practice._options', ['question' => $question, 'name' => 'chosen', 'required' => true])
            @error('chosen') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            <div class="mt-5 flex items-center justify-between">
                <a href="{{ route('academy.practice.show', $attempt->set) }}" class="text-sm text-slate-500 hover:underline">{{ __('Stop for now') }}</a>
                <x-button>{{ __('Check my answer') }}</x-button>
            </div>
        </form>
    </div>
</x-layouts.app>
