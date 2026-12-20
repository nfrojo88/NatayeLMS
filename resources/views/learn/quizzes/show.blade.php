@php
    use App\Domains\Assessments\Enums\AttemptStatus;
    use App\Domains\Assessments\Enums\QuestionType;
@endphp
<x-layouts.app :title="$assessment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('learn.assignments.index') }}" class="text-indigo-700 hover:underline">← {{ __('My work') }}</a>
        <span>{{ $assessment->offering->subject->name }}</span>
        <span>{{ __(':count questions · :points points', ['count' => $assessment->questions->count(), 'points' => (float) $assessment->max_score]) }}</span>
        @if ($assessment->time_limit_minutes)<span>{{ __(':count minutes', ['count' => $assessment->time_limit_minutes]) }}</span>@endif
        @if ($assessment->closes_at)<span>{{ __('Closes :date', ['date' => $school->local($assessment->closes_at)]) }}</span>@endif
    </div>

    @if ($attempt === null)
        <x-panel class="max-w-2xl">
            @if ($assessment->isOpen())
                <ul class="mb-4 list-disc space-y-1 pl-5 text-sm">
                    <li>{{ __('You can submit this quiz once. Make sure you have time to finish it.') }}</li>
                    @if ($assessment->time_limit_minutes)
                        <li>{{ __('You have :count minutes from the moment you start. The clock keeps running if you leave the page.', ['count' => $assessment->time_limit_minutes]) }}</li>
                    @endif
                    <li>{{ __('Your answers are saved as you go. If your connection drops, open the quiz again to continue.') }}</li>
                    <li>{{ __('When the time is up, the answers you saved are submitted for you.') }}</li>
                </ul>
                <form method="POST" action="{{ route('learn.quizzes.start', $assessment) }}">@csrf <x-button>{{ __('Start quiz') }}</x-button></form>
            @elseif ($assessment->scheduled_at?->isFuture())
                <p class="text-sm text-slate-600">{{ __('This quiz opens :date.', ['date' => $school->local($assessment->scheduled_at)]) }}</p>
            @else
                <p class="text-sm text-slate-600">{{ __('This quiz is closed.') }}</p>
            @endif
        </x-panel>
    @elseif ($attempt->status === AttemptStatus::InProgress)
        <div class="sticky top-0 z-10 mb-4 flex max-w-3xl flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-slate-200 bg-surface/95 px-4 py-3 text-sm shadow-sm backdrop-blur">
            @if ($attempt->deadline_at)
                <span class="font-semibold tabular-nums" data-quiz-timer="{{ $attempt->deadline_at->getTimestampMs() }}" data-now="{{ now()->getTimestampMs() }}" aria-live="off">
                    {{ __('Ends :time', ['time' => $school->local($attempt->deadline_at, 'H:i')]) }}
                </span>
            @endif
            <span class="text-slate-600"><span data-quiz-answered>{{ $answers->filter(fn ($a) => ($a->answer_json['value'] ?? null) !== null && ($a->answer_json['value'] ?? null) !== '')->count() }}</span> / {{ $questions->count() }} {{ __('answered') }}</span>
            <span class="text-slate-500" data-quiz-saved role="status">{{ $attempt->saved_at ? __('Saved :time', ['time' => $school->local($attempt->saved_at, 'H:i')]) : '' }}</span>
            <nav class="flex flex-wrap gap-1" aria-label="{{ __('Questions') }}">
                @foreach ($questions as $question)
                    @php($value = $answers->get($question->id)?->answer_json['value'] ?? null)
                    <a href="#q-{{ $question->id }}" data-quiz-chip="{{ $question->id }}"
                       class="flex h-7 w-7 items-center justify-center rounded-md border text-xs {{ $value !== null && $value !== '' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 text-slate-600' }}">{{ $loop->iteration }}</a>
                @endforeach
            </nav>
        </div>

        <form method="POST" action="{{ route('learn.quizzes.submit', $assessment) }}" class="max-w-3xl space-y-4"
              data-quiz-form data-save-url="{{ route('learn.quizzes.save', $assessment) }}"
              data-saved-label="{{ __('Saved :time') }}" data-saving-label="{{ __('Saving…') }}" data-offline-label="{{ __('Not saved — check your connection') }}"
              data-time-up-label="{{ __('Time is up — submitting your answers…') }}">
            @csrf
            @foreach ($questions as $question)
                @php($value = $answers->get($question->id)?->answer_json['value'] ?? null)
                <x-panel id="q-{{ $question->id }}" class="scroll-mt-28">
                    <p class="mb-3 font-medium">{{ $loop->iteration }}. {{ $question->question_text }} <span class="text-sm font-normal text-slate-500">({{ __(':points pt', ['points' => (float) $question->points]) }})</span></p>
                    @if ($question->question_type === QuestionType::MultipleChoice)
                        @foreach (\App\Domains\Assessments\Actions\TakeQuiz::optionOrder($assessment, $question, $attempt) as $i)
                            <label class="mb-1 flex items-center gap-2 rounded-lg px-2 py-1 text-sm hover:bg-slate-50"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}" @checked($value !== null && (int) $value === $i)> {{ $question->options()[$i] }}</label>
                        @endforeach
                    @elseif ($question->question_type === QuestionType::TrueFalse)
                        <label class="mr-4 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="true" @checked($value === true)> {{ __('True') }}</label>
                        <label class="text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="false" @checked($value === false)> {{ __('False') }}</label>
                    @else
                        <textarea name="answers[{{ $question->id }}]" rows="3" maxlength="2000" aria-label="{{ __('Answer to question :number', ['number' => $loop->iteration]) }}"
                                  class="input w-full text-sm">{{ $value }}</textarea>
                    @endif
                </x-panel>
            @endforeach
            <x-button data-confirm="{{ __('Submit your answers? You cannot change them afterwards.') }}">{{ __('Submit answers') }}</x-button>
        </form>
    @else
        <x-panel class="max-w-3xl">
            <p class="text-sm">{{ __('You submitted this quiz :date.', ['date' => $attempt->submitted_at ? $school->local($attempt->submitted_at) : '']) }}</p>
            @if ($released && $mark)
                <p class="mt-2 text-lg font-semibold">{{ $mark->is_absent ? __('Absent') : (float) $mark->score.' / '.(float) $assessment->max_score }}</p>
                <ol class="mt-4 space-y-3 text-sm">
                    @foreach ($questions as $question)
                        @php($answer = $answers->get($question->id))
                        @php($full = $answer?->score_awarded !== null && (float) $answer->score_awarded >= (float) $question->points)
                        <li class="rounded-lg border p-3 {{ $answer?->score_awarded === null ? 'border-slate-200' : ($full ? 'border-green-200 bg-green-50/50' : 'border-red-200 bg-red-50/40') }}">
                            <p class="font-medium">{{ $loop->iteration }}. {{ $question->question_text }}</p>
                            <p class="text-slate-600">{{ __('Your answer') }}: {{ $answer?->display($question) ?? '—' }} · {{ $answer?->score_awarded !== null ? (float) $answer->score_awarded : '—' }} / {{ (float) $question->points }}</p>
                            @if ($assessment->reveal_answers && ! $full)
                                <p class="text-green-800">{{ __('Correct answer') }}: {{ $question->correctText() }}</p>
                            @endif
                            @if ($assessment->reveal_answers && filled($question->explanation))
                                <p class="mt-1 text-slate-700"><span class="font-medium">{{ __('Why') }}:</span> {{ $question->explanation }}</p>
                            @endif
                            @if ($answer?->feedback)<p class="mt-1 text-slate-500">{{ __('Teacher') }}: {{ $answer->feedback }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-2 text-sm text-slate-600">{{ __('Your mark will appear here when your teacher releases it.') }}</p>
            @endif
        </x-panel>
    @endif
</x-layouts.app>
