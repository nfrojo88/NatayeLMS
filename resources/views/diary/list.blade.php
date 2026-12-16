<x-layouts.app :title="$title" :subtitle="__('What each class covered in the last 14 days, and the homework. Useful after a day away.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    @forelse ($entries->groupBy(fn ($e) => $e->entry_date->toDateString()) as $day => $dayEntries)
        <section class="mb-5">
            <h2 class="mb-2 text-sm font-semibold text-slate-700">{{ $dayEntries->first()->entry_date->translatedFormat('l, M j') }}</h2>
            <div class="space-y-2">
                @foreach ($dayEntries as $entry)
                    <article class="card p-4 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ $entry->offering->subject->name }}@if ($entry->offering->teacher?->user) <span class="font-normal normal-case tracking-normal text-slate-500">· {{ $entry->offering->teacher->user->name }}</span>@endif</p>
                        <p class="mt-1 font-medium text-slate-800">{{ $entry->topic }}</p>
                        @if ($entry->notes)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $entry->notes }}</p>@endif
                        @if ($entry->homework)
                            <p class="mt-2 rounded-lg bg-indigo-50 px-3 py-2 text-indigo-900"><span class="font-semibold">{{ __('Homework') }}:</span> <span class="whitespace-pre-line">{{ $entry->homework }}</span></p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <x-empty-state icon="book" :title="__('Nothing in the diary yet')">{{ __('Teachers write here what each class covered. Check again after school.') }}</x-empty-state>
    @endforelse
</x-layouts.app>
