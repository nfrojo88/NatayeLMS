@php
    use App\Domains\Assessments\Enums\AttemptStatus;
    use App\Domains\Assessments\Enums\QuestionType;
@endphp
<x-layouts.app :title="$assessment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('learn.assignments.index') }}" class="text-indigo-700 hover:underline">← {{ __('My work') }}</a>
        <span>{{ $assessment->offering->subject->name }}</span>
        <span>{{ __(':count questions · :points points', ['count' => $assessment->questions->count(), 'points' => (float) $assessment->max_score]) }}</span>
        @if ($assessment->closes_at)<span>{{ __('Closes :date', ['date' => $school->local($assessment->closes_at)]) }}</span>@endif
    </div>

    @if ($attempt === null)
        <x-panel class="max-w-2xl">
            @if ($assessment->isOpen())
                <p class="mb-4 text-sm">{{ __('You can submit this quiz once. Make sure you have time to finish it.') }}</p>
                <form method="POST" action="{{ route('learn.quizzes.start', $assessment) }}">@csrf <x-button>{{ __('Start quiz') }}</x-button></form>
            @elseif ($assessment->scheduled_at?->isFuture())
                <p class="text-sm text-slate-600">{{ __('This quiz opens :date.', ['date' => $school->local($assessment->scheduled_at)]) }}</p>
            @else
                <p class="text-sm text-slate-600">{{ __('This quiz is closed.') }}</p>
            @endif
        </x-panel>
    @elseif ($attempt->status === AttemptStatus::InProgress && $assessment->isOpen())
        <form method="POST" action="{{ route('learn.quizzes.submit', $assessment) }}" class="max-w-3xl space-y-4">
            @csrf
            @foreach ($assessment->questions as $question)
                <x-panel>
                    <p class="mb-3 font-medium">{{ $loop->iteration }}. {{ $question->question_text }} <span class="text-sm font-normal text-slate-500">({{ __(':points pt', ['points' => (float) $question->points]) }})</span></p>
                    @if ($question->question_type === QuestionType::MultipleChoice)
                        @foreach ($question->options() as $i => $option)
                            <label class="mb-1 flex items-center gap-2 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}"> {{ $option }}</label>
                        @endforeach
                    @elseif ($question->question_type === QuestionType::TrueFalse)
                        <label class="mr-4 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="true"> {{ __('True') }}</label>
                        <label class="text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="false"> {{ __('False') }}</label>
                    @else
                        <textarea name="answers[{{ $question->id }}]" rows="3" maxlength="2000" aria-label="{{ __('Answer to question :number', ['number' => $loop->iteration]) }}"
                                  class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @endif
                </x-panel>
            @endforeach
            <x-button onclick="return confirm(@js(__('Submit your answers? You cannot change them afterwards.')))">{{ __('Submit answers') }}</x-button>
        </form>
    @else
        <x-panel class="max-w-3xl">
            <p class="text-sm">{{ __('You submitted this quiz :date.', ['date' => $attempt->submitted_at ? $school->local($attempt->submitted_at) : '']) }}</p>
            @if ($released && $mark)
                <p class="mt-2 text-lg font-semibold">{{ $mark->is_absent ? __('Absent') : (float) $mark->score.' / '.(float) $assessment->max_score }}</p>
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm">
                    @foreach ($assessment->questions as $question)
                        @php($answer = $answers->get($question->id))
                        <li>
                            <p class="font-medium">{{ $question->question_text }}</p>
                            <p class="text-slate-600">{{ __('Your answer') }}: {{ $answer?->display($question) ?? '—' }} · {{ $answer?->score_awarded !== null ? (float) $answer->score_awarded : '—' }} / {{ (float) $question->points }}</p>
                            @if ($answer?->feedback)<p class="text-slate-500">{{ $answer->feedback }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-2 text-sm text-slate-600">{{ __('Your mark will appear here when your teacher releases it.') }}</p>
            @endif
        </x-panel>
    @endif
</x-layouts.app>
