<x-layouts.app :title="$title" :subtitle="__('Praise and concerns that teachers chose to share with the family.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    <div class="space-y-3">
        @forelse ($notes as $note)
            <article class="card p-4 text-sm">
                <header class="flex flex-wrap items-center gap-2">
                    <x-badge :color="$note->kind->color()">{{ $note->kind->label() }}</x-badge>
                    <span class="font-medium">{{ $note->category->label() }}</span>
                    <span class="text-xs text-slate-500">{{ $note->noted_on->translatedFormat('D, M j, Y') }}</span>
                </header>
                <p class="mt-2 whitespace-pre-line text-slate-700">{{ $note->note }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $note->writtenBy?->user?->name }}@if ($note->offering?->subject) · {{ $note->offering->subject->name }}@endif</p>
            </article>
        @empty
            <x-empty-state icon="document" :title="__('No notes from teachers yet')">{{ __('When a teacher shares praise or a concern, it appears here.') }}</x-empty-state>
        @endforelse
        {{ $notes->links() }}
    </div>
</x-layouts.app>
