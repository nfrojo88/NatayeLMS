@php
    $att = $week['attendance'];
    $pct = fn ($score, $max) => (float) $max > 0 ? round((float) $score * 100 / (float) $max).'%' : (float) $score;
@endphp
<x-layouts.app :title="__(':name\'s week', ['name' => $student->first_name])">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a>
        <span class="font-medium text-slate-800">{{ __(':from – :to', ['from' => $week['weekStart']->translatedFormat('M j'), 'to' => $week['weekEnd']->translatedFormat('M j, Y')]) }}</span>
        <a href="{{ route('family.week', ['student' => $student, 'start' => $previous->toDateString()]) }}" class="text-indigo-700 hover:underline">← {{ __('Previous week') }}</a>
        @if ($next)<a href="{{ route('family.week', ['student' => $student, 'start' => $next->toDateString()]) }}" class="text-indigo-700 hover:underline">{{ __('Next week') }} →</a>@endif
        @if ($week['academic'])<a href="{{ route('family.progress', $student) }}" class="ml-auto text-indigo-700 hover:underline">{{ __('Term progress report') }} →</a>@endif
    </div>

    @if ($week['empty'])
        <x-panel><p class="text-sm text-slate-600">{{ __('Nothing was recorded this week. It may have been a holiday.') }}</p></x-panel>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <x-panel :title="__('Attendance')">
                @if ($att['days'] === 0)
                    <p class="text-sm text-slate-500">{{ __('No registers this week.') }}</p>
                @elseif ($att['absences']->isEmpty())
                    <p class="text-sm"><x-badge color="green">{{ __('In class every day') }}</x-badge> <span class="text-slate-600">{{ trans_choice('{1} :count school day with registers|[2,*] :count school days with registers', $att['days']) }}</span></p>
                @else
                    <ul class="space-y-1 text-sm">
                        @foreach ($att['absences'] as $record)
                            <li><x-badge color="red">{{ __('Absent') }}</x-badge> {{ $record->session->attendance_date->translatedFormat('l, M j') }} · {{ $record->session->offering->subject->name }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($att['late'] > 0)<p class="mt-2 text-sm text-amber-700">{{ trans_choice('{1} Late once.|[2,*] Late :count times.', $att['late']) }}</p>@endif
                @if ($att['excused'] > 0)<p class="mt-1 text-sm text-slate-600">{{ trans_choice('{1} :count excused absence.|[2,*] :count excused absences.', $att['excused']) }}</p>@endif
                <a href="{{ route('family.absences.index', $student) }}" class="mt-3 inline-block text-sm text-indigo-700 hover:underline">{{ __('Report an absence') }}</a>
            </x-panel>

            @if ($week['academic'])
                <x-panel :title="__('New marks')">
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($week['marks'] as $mark)
                            <li class="flex justify-between gap-3 py-2">
                                <span>{{ $mark->assessment->offering->subject->name }} · {{ $mark->assessment->title }}</span>
                                <span class="font-medium tabular-nums">{{ $mark->is_absent ? __('Absent') : (float) $mark->score.' / '.(float) $mark->assessment->max_score.' ('.$pct($mark->score, $mark->assessment->max_score).')' }}</span>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">{{ __('No new marks this week.') }}</li>
                        @endforelse
                        @foreach ($week['grades'] as $grade)
                            <li class="flex justify-between gap-3 py-2">
                                <span>{{ $grade->submission->assignment->offering->subject->name }} · {{ $grade->submission->assignment->title }} <span class="text-xs text-slate-500">({{ __('homework') }})</span></span>
                                <span class="font-medium tabular-nums">{{ (float) $grade->score }} / {{ (float) $grade->submission->assignment->max_score }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>

                <x-panel :title="__('Homework due this week')">
                    @php($hw = $week['homework'])
                    @if ($hw['due']->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('No homework was due.') }}</p>
                    @else
                        <p class="mb-2 text-sm">{{ __(':done of :total handed in', ['done' => $hw['handedIn'], 'total' => $hw['due']->count()]) }}@if ($hw['late'] > 0) · {{ trans_choice('{1} :count late|[2,*] :count late', $hw['late']) }}@endif</p>
                        <ul class="space-y-1 text-sm">
                            @foreach ($hw['due'] as $a)
                                <li class="flex justify-between gap-3">
                                    <span>{{ $a->offering->subject->name }} · {{ $a->title }}</span>
                                    @if ($a->submissions->isEmpty())<x-badge color="red">{{ __('Missing') }}</x-badge>@elseif ($a->submissions->every(fn ($s) => $s->is_late))<x-badge color="amber">{{ __('Late') }}</x-badge>@else<x-badge color="green">{{ __('Handed in') }}</x-badge>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                <x-panel :title="__('Coming next week')">
                    <ul class="space-y-1 text-sm">
                        @foreach ($week['nextTests'] as $test)
                            <li class="flex justify-between gap-3"><span><x-badge color="indigo">{{ $test->assessment_type->label() }}</x-badge> {{ $test->offering->subject->name }} · {{ $test->title }}</span><span class="text-slate-500">{{ $school->local($test->scheduled_at, 'D M j') }}</span></li>
                        @endforeach
                        @foreach ($week['nextHomework'] as $a)
                            <li class="flex justify-between gap-3"><span>{{ __('Homework') }}: {{ $a->offering->subject->name }} · {{ $a->title }}</span><span class="text-slate-500">{{ __('due :date', ['date' => $school->local($a->due_at, 'D M j')]) }}</span></li>
                        @endforeach
                        @if ($week['nextTests']->isEmpty() && $week['nextHomework']->isEmpty())
                            <li class="text-slate-500">{{ __('No tests or homework set for next week yet.') }}</li>
                        @endif
                    </ul>
                </x-panel>

                @if ($week['lessons'] > 0 || $week['checks'] > 0)
                    <x-panel :title="__('Online learning')">
                        <p class="text-sm">{{ trans_choice('{0} No online lessons finished.|{1} Finished :count online lesson.|[2,*] Finished :count online lessons.', $week['lessons']) }}
                            @if ($week['checks'] > 0) {{ trans_choice('{1} Took :count lesson check.|[2,*] Took :count lesson checks.', $week['checks']) }}@endif</p>
                    </x-panel>
                @endif
            @endif

            @if ($week['notes']->isNotEmpty())
                <x-panel :title="__('Notes from teachers')">
                    <ul class="space-y-3 text-sm">
                        @foreach ($week['notes'] as $note)
                            <li>
                                <x-badge :color="$note->kind->value === 'praise' ? 'green' : 'amber'">{{ $note->kind->label() }}</x-badge>
                                <span class="text-slate-500">{{ $note->noted_on->translatedFormat('M j') }} · {{ $note->writtenBy?->user?->name }}</span>
                                <p class="mt-1">{{ $note->note }}</p>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>
            @endif
        </div>
    @endif
</x-layouts.app>
