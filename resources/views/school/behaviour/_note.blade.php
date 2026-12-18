<article class="card p-4 text-sm">
    <header class="flex flex-wrap items-center gap-2">
        <x-badge :color="$note->kind->color()">{{ $note->kind->label() }}</x-badge>
        <span class="font-medium">{{ $note->category->label() }}</span>
        @if ($showStudent ?? false)
            <a href="{{ route('school.students.behaviour', $note->student) }}" class="text-indigo-700 hover:underline">{{ $note->student->fullName() }}</a>
        @endif
        <span class="text-xs text-slate-500">{{ $note->noted_on->translatedFormat('D, M j, Y') }}</span>
        @if ($note->shared_with_family)
            <x-badge color="indigo">{{ __('Shared with the family') }}</x-badge>
        @else
            <x-badge color="slate">{{ __('Staff only') }}</x-badge>
        @endif
    </header>
    <p class="mt-2 whitespace-pre-line text-slate-700">{{ $note->note }}</p>
    <footer class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span>{{ $note->writtenBy?->user?->name }}@if ($note->offering?->subject) · {{ $note->offering->subject->name }}@endif</span>
        @if ($behaviour->canRemove($note))
            <form method="POST" action="{{ route('school.students.behaviour.destroy', [$note->student_id, $note]) }}" data-confirm="{{ __('Delete this note?') }}">
                @csrf
                @method('DELETE')
                <button class="text-red-700 hover:underline">{{ __('Delete') }}</button>
            </form>
        @endif
    </footer>
</article>
