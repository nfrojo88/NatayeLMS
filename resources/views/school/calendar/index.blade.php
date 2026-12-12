<x-layouts.app :title="__('Calendar')">
    @php
        $chip = [
            'slate' => 'bg-slate-100 text-slate-700',
            'green' => 'bg-green-100 text-green-800',
            'amber' => 'bg-amber-100 text-amber-800',
            'red' => 'bg-red-100 text-red-800',
            'indigo' => 'bg-indigo-100 text-indigo-800',
        ];
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('school.calendar.index', ['month' => $month->subMonth()->format('Y-m')]) }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-50" aria-label="{{ __('Previous month') }}">←</a>
        <h2 class="min-w-40 text-center text-lg font-semibold">{{ $month->translatedFormat('F Y') }}</h2>
        <a href="{{ route('school.calendar.index', ['month' => $month->addMonth()->format('Y-m')]) }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-50" aria-label="{{ __('Next month') }}">→</a>
        @unless ($month->isSameMonth($today))
            <a href="{{ route('school.calendar.index') }}" class="text-sm text-indigo-700 hover:underline">{{ __('This month') }}</a>
        @endunless
        @can('calendar.manage')
            <a href="{{ route('school.calendar.create') }}" class="ml-auto rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Add to calendar') }}</a>
        @endcan
    </div>

    {{-- Month grid on wider screens; the list below is enough on phones. --}}
    <div class="mb-6 hidden overflow-hidden rounded-xl border border-slate-200 bg-white md:block">
        <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-medium text-slate-600">
            @foreach ($weeks[0] as $cell)
                <div class="py-2">{{ $cell['date']->translatedFormat('D') }}</div>
            @endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="grid grid-cols-7 border-b border-slate-100 last:border-0">
                @foreach ($week as $cell)
                    <div class="min-h-24 border-r border-slate-100 p-1.5 text-xs last:border-0 {{ $cell['inMonth'] ? '' : 'bg-slate-50 text-slate-400' }}">
                        <div class="mb-1 flex justify-end">
                            <span class="{{ $cell['date']->isSameDay($today) ? 'rounded-full bg-indigo-600 px-1.5 font-semibold text-white' : '' }}">{{ $cell['date']->day }}</span>
                        </div>
                        @foreach ($cell['events'] as $event)
                            <p class="mb-0.5 truncate rounded px-1 py-0.5 {{ $chip[$event->category->color()] }}" title="{{ $event->title }}">{{ $event->title }}</p>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <x-panel :title="__('This month')">
        @forelse ($events as $event)
            <div class="flex flex-wrap items-start gap-3 border-b border-slate-100 py-3 text-sm last:border-0">
                <div class="w-48 shrink-0 text-slate-600">{{ $event->dateLabel() }}</div>
                <div class="min-w-0 flex-1">
                    <p class="font-medium">
                        {{ $event->title }}
                        <x-badge :color="$event->category->color()">{{ $event->category->label() }}</x-badge>
                        @if ($event->category->noClasses())
                            <x-badge color="slate">{{ __('No classes') }}</x-badge>
                        @endif
                        @if ($event->audience === \App\Domains\Calendar\Enums\EventAudience::Staff)
                            <x-badge color="slate">{{ __('Staff only') }}</x-badge>
                        @endif
                    </p>
                    @if ($event->description)
                        <p class="mt-1 whitespace-pre-line text-slate-600">{{ $event->description }}</p>
                    @endif
                </div>
                @can('calendar.manage')
                    <a href="{{ route('school.calendar.edit', $event) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                @endcan
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('Nothing on the calendar this month.') }}</p>
        @endforelse
    </x-panel>
</x-layouts.app>
