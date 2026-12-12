{{-- Today's classes. $today from Agenda::studentToday. --}}
@if ($today['noClasses'])
    <p class="rounded-xl bg-green-50 px-3 py-2 text-sm text-green-800">{{ __('No classes today: :event.', ['event' => $today['noClasses']->title]) }}</p>
@elseif ($today['periods']->isEmpty())
    <p class="text-sm text-slate-500">{{ __('No classes on the timetable today.') }}</p>
@else
    @foreach ($today['periods'] as $period)
        <div class="flex gap-3 border-t border-slate-100 py-1.5 text-sm first:border-0">
            <span class="w-24 shrink-0 font-medium tabular-nums tracking-tight text-xs leading-5">{{ $period->timeRange() }}</span>
            <span>{{ $period->subject->name }}@if ($period->room) <span class="text-xs text-slate-500">· {{ __('Room :room', ['room' => $period->room]) }}</span>@endif</span>
        </div>
    @endforeach
@endif
