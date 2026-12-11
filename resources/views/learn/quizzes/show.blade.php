@php
    use App\Domains\Assessments\Enums\AttemptStatus;
    use App\Domains\Assessments\Enums\QuestionType;
@endphp
<x-layouts.app :title="$assessment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('learn.assignments.index') }}" class="text-indigo-700 hover:underline">← My work</a>
        <span>{{ $assessment->offering->subject->name }}</span>
        <span>{{ $assessment->questions->count() }} {{ Str::plural('question', $assessment->questions->count()) }} · {{ (float) $assessment->max_score }} points</span>
        @if ($assessment->closes_at)<span>Closes {{ $school->local($assessment->closes_at) }}</span>@endif
    </div>

    @if ($attempt === null)
        <x-panel class="max-w-2xl">
            @if ($assessment->isOpen())
                <p class="mb-4 text-sm">You can submit this quiz once. Make sure you have time to finish it.</p>
                <form method="POST" action="{{ route('learn.quizzes.start', $assessment) }}">@csrf <x-button>Start quiz</x-button></form>
            @elseif ($assessment->scheduled_at?->isFuture())
                <p class="text-sm text-slate-600">This quiz opens {{ $school->local($assessment->scheduled_at) }}.</p>
            @else
                <p class="text-sm text-slate-600">This quiz is closed.</p>
            @endif
        </x-panel>
    @elseif ($attempt->status === AttemptStatus::InProgress && $assessment->isOpen())
        <form method="POST" action="{{ route('learn.quizzes.submit', $assessment) }}" class="max-w-3xl space-y-4">
            @csrf
            @foreach ($assessment->questions as $question)
                <x-panel>
                    <p class="mb-3 font-medium">{{ $loop->iteration }}. {{ $question->question_text }} <span class="text-sm font-normal text-slate-500">({{ (float) $question->points }} pt)</span></p>
                    @if ($question->question_type === QuestionType::MultipleChoice)
                        @foreach ($question->options() as $i => $option)
                            <label class="mb-1 flex items-center gap-2 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}"> {{ $option }}</label>
                        @endforeach
                    @elseif ($question->question_type === QuestionType::TrueFalse)
                        <label class="mr-4 text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="true"> True</label>
                        <label class="text-sm"><input type="radio" name="answers[{{ $question->id }}]" value="false"> False</label>
                    @else
                        <textarea name="answers[{{ $question->id }}]" rows="3" maxlength="2000" aria-label="Answer to question {{ $loop->iteration }}"
                                  class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @endif
                </x-panel>
            @endforeach
            <x-button onclick="return confirm('Submit your answers? You cannot change them afterwards.')">Submit answers</x-button>
        </form>
    @else
        <x-panel class="max-w-3xl">
            <p class="text-sm">You submitted this quiz {{ $attempt->submitted_at ? $school->local($attempt->submitted_at) : '' }}.</p>
            @if ($released && $mark)
                <p class="mt-2 text-lg font-semibold">{{ $mark->is_absent ? 'Absent' : (float) $mark->score.' / '.(float) $assessment->max_score }}</p>
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm">
                    @foreach ($assessment->questions as $question)
                        @php($answer = $answers->get($question->id))
                        <li>
                            <p class="font-medium">{{ $question->question_text }}</p>
                            <p class="text-slate-600">Your answer: {{ $answer?->display($question) ?? '—' }} · {{ $answer?->score_awarded !== null ? (float) $answer->score_awarded : '—' }} / {{ (float) $question->points }}</p>
                            @if ($answer?->feedback)<p class="text-slate-500">{{ $answer->feedback }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-2 text-sm text-slate-600">Your mark will appear here when your teacher releases it.</p>
            @endif
        </x-panel>
    @endif
</x-layouts.app>
