<x-layouts.app title="My work">
    <x-panel title="Assignments" class="mb-6">
        @if ($assignments->isEmpty())
            <p class="text-sm text-slate-500">No assignments yet.</p>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($assignments as $assignment)
                    @php($latest = $assignment->submissions->sortByDesc('attempt_number')->first())
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <a href="{{ route('learn.assignments.show', $assignment) }}" class="font-medium text-indigo-700 hover:underline">{{ $assignment->title }}</a>
                            <span class="text-slate-500">· {{ $assignment->offering->subject->name }}</span>
                            @if ($assignment->due_at)<p class="text-xs text-slate-500">Due {{ $school->local($assignment->due_at) }}</p>@endif
                        </div>
                        @if ($latest?->grade?->isReleased())
                            <x-badge color="green">{{ (float) $latest->grade->score }} / {{ (float) $assignment->max_score }}</x-badge>
                        @elseif ($latest)
                            <x-badge color="indigo">Submitted</x-badge>
                        @elseif ($assignment->isPastDue())
                            <x-badge color="red">Missing</x-badge>
                        @else
                            <x-badge color="amber">To do</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>

    <x-panel title="Online quizzes">
        @if ($quizzes->isEmpty())
            <p class="text-sm text-slate-500">No quizzes yet.</p>
        @else
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($quizzes as $quiz)
                    @php($attempt = $attempts->get($quiz->id))
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <a href="{{ route('learn.quizzes.show', $quiz) }}" class="font-medium text-indigo-700 hover:underline">{{ $quiz->title }}</a>
                            <span class="text-slate-500">· {{ $quiz->offering->subject->name }}</span>
                            @if ($quiz->closes_at)<p class="text-xs text-slate-500">Closes {{ $school->local($quiz->closes_at) }}</p>@endif
                        </div>
                        @if ($attempt)
                            <x-badge color="indigo">{{ $attempt->status->label() }}</x-badge>
                        @elseif ($quiz->isOpen())
                            <x-badge color="amber">Open now</x-badge>
                        @else
                            <x-badge>{{ $quiz->scheduled_at?->isFuture() ? 'Opens '.$school->local($quiz->scheduled_at) : 'Closed' }}</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-panel>
</x-layouts.app>
