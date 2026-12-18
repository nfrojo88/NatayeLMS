<x-layouts.app :title="$title">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    @if ($empty)
        <x-empty-state :title="__('No timetable yet')">
            {{ $perspective === 'teacher' ? __('No periods are on the timetable for your classes this year.') : __('The school has not added periods for this class yet.') }}
        </x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-600">{{ $days[0]['date']->isFuture() ? __('Next week') : __('This week') }} · {{ $days[0]['date']->translatedFormat('M j') }} – {{ end($days)['date']->translatedFormat('M j, Y') }}</p>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($days as $day)
                <section class="rounded-xl border bg-surface p-4 {{ $day['today'] ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                    <h2 class="mb-3 flex items-baseline justify-between font-semibold">
                        <span>{{ $day['name'] }}</span>
                        <span class="text-xs font-normal text-slate-500">{{ $day['today'] ? __('Today') : $day['date']->translatedFormat('M j') }}</span>
                    </h2>
                    @if ($day['noClasses'])
                        <p class="mb-2 rounded-xl bg-green-50 px-3 py-2 text-sm text-green-800">{{ __('No classes: :event', ['event' => $day['noClasses']->title]) }}</p>
                    @endif
                    @if ($perspective === 'teacher' && ($day['away'] ?? false) === true)
                        <p class="mb-2 rounded-xl bg-slate-100 px-3 py-2 text-sm text-slate-700">{{ __('You are recorded as away on this day.') }}</p>
                    @endif
                    @foreach ($day['covers'] ?? [] as $cover)
                        <div class="mb-2 flex gap-3 rounded-xl bg-indigo-50 px-3 py-2 text-sm text-indigo-900">
                            <span class="w-24 shrink-0 font-medium tabular-nums tracking-tight text-xs leading-5">{{ $cover->entry->timeRange() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="font-medium">{{ __('Cover') }}: {{ $cover->entry->subject->name }}</span>
                                <span class="block text-xs">{{ $cover->entry->section->label() }}@if ($cover->entry->room) · {{ __('Room :room', ['room' => $cover->entry->room]) }}@endif · {{ __('for :name', ['name' => $cover->absence->membership->user->name]) }}</span>
                            </span>
                        </div>
                    @endforeach
                    @forelse ($day['periods'] as $period)
                        <div class="flex gap-3 border-t border-slate-100 py-2 text-sm first-of-type:border-0 {{ $day['noClasses'] ? 'text-slate-400 line-through' : '' }}">
                            <span class="w-24 shrink-0 font-medium tabular-nums tracking-tight text-xs leading-5">{{ $period->timeRange() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="font-medium">{{ $period->subject->name }}</span>
                                <span class="block text-xs text-slate-500">
                                    @if ($perspective === 'teacher')
                                        {{ $period->section->label() }}
                                    @else
                                        {{ $period->teacher?->user->name ?? __('No teacher') }}
                                    @endif
                                    @if ($period->room) · {{ __('Room :room', ['room' => $period->room]) }} @endif
                                </span>
                                @if ($perspective !== 'teacher' && is_array($day['away'] ?? null) && array_key_exists($period->id, $day['away']))
                                    <span class="mt-0.5 block text-xs font-medium text-amber-800">{{ $day['away'][$period->id] ? __('Teacher away · cover: :name', ['name' => $day['away'][$period->id]]) : __('Teacher away') }}</span>
                                @endif
                            </span>
                        </div>
                    @empty
                        @if (($day['covers'] ?? collect())->isEmpty())
                            <p class="text-sm text-slate-500">{{ __('No periods.') }}</p>
                        @endif
                    @endforelse
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.app>
