@if ($absences->isEmpty())
    <p class="text-sm text-slate-500">{{ $empty }}</p>
@else
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($absences as $absence)
            @php($missed = $periods[$absence->id])
            @php($open = $missed->whereNull('cover')->count())
            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                <span>
                    <a href="{{ route('school.cover.show', $absence) }}" class="font-medium text-indigo-700 hover:underline">{{ $absence->membership->user->name }}</a>
                    <span class="block text-xs text-slate-500">
                        {{ $absence->starts_on->isSameDay($absence->ends_on) ? $absence->starts_on->translatedFormat('D, M j') : $absence->starts_on->translatedFormat('D, M j').' – '.$absence->ends_on->translatedFormat('D, M j') }}
                        · {{ $absence->reason->label() }}
                    </span>
                </span>
                @if ($missed->isEmpty())
                    <x-badge>{{ __('No periods missed') }}</x-badge>
                @elseif ($open > 0)
                    <x-badge color="amber">{{ trans_choice(':count of :total periods without cover|:count of :total periods without cover', $open, ['count' => $open, 'total' => $missed->count()]) }}</x-badge>
                @else
                    <x-badge color="green">{{ trans_choice('{1} :count period covered|[2,*] All :count periods covered', $missed->count()) }}</x-badge>
                @endif
            </li>
        @endforeach
    </ul>
@endif
