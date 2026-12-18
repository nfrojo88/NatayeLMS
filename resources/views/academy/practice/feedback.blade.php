<x-layouts.app :title="$attempt->set->title" :subtitle="__('Question :position of :total', ['position' => $position, 'total' => $total])">
    <div class="max-w-3xl">
        <div @class(['mb-4 rounded-xl px-4 py-3 text-sm font-semibold', 'bg-green-50 text-green-900' => $answer->is_correct, 'bg-red-50 text-red-900' => ! $answer->is_correct])>
            {{ $answer->is_correct ? __('Correct! Well done.') : __('Not quite. The right answer is :letter.', ['letter' => \App\Domains\Academy\Models\AcademyQuestion::letter($question->correct_option)]) }}
        </div>
        <div class="card p-6">
            @include('academy.practice._explained', ['question' => $question, 'chosen' => $answer->chosen_option])
        </div>
        <div class="mt-5 flex justify-end">
            @if ($attempt->isFinished())
                <a href="{{ route('academy.attempts.result', $attempt) }}" class="btn btn-primary">{{ __('See your score') }} →</a>
            @else
                <a href="{{ route('academy.attempts.show', $attempt) }}" class="btn btn-primary">{{ __('Next question') }} →</a>
            @endif
        </div>
    </div>
</x-layouts.app>
