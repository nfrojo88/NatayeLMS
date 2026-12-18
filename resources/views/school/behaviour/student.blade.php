<x-layouts.app :title="__('Behaviour notes · :name', ['name' => $student->fullName()])" :subtitle="__('Praise and concerns recorded by teachers. Notes marked \'Shared with the family\' can be read by the student and their parents.')">
    <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        @can('students.view')
            <a href="{{ route('school.students.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a>
        @endcan
        @if ($student->activeEnrollment)
            <span>{{ $student->activeEnrollment->section->label() }}</span>
        @endif
        <x-badge color="green">{{ trans_choice(':count praise|:count praise', $totals['praise'] ?? 0, ['count' => $totals['praise'] ?? 0]) }}</x-badge>
        <x-badge color="amber">{{ trans_choice(':count concern|:count concerns', $totals['concern'] ?? 0, ['count' => $totals['concern'] ?? 0]) }}</x-badge>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        @if ($canRecord)
            <x-panel :title="__('Add a note')" class="lg:col-span-1">
                @include('school.behaviour._form', ['action' => route('school.students.behaviour.store', $student)])
            </x-panel>
        @endif

        <div @class(['space-y-3', 'lg:col-span-2' => $canRecord, 'lg:col-span-3' => ! $canRecord])>
            @forelse ($notes as $note)
                @include('school.behaviour._note', ['note' => $note])
            @empty
                <x-empty-state icon="document" :title="__('No behaviour notes yet')">{{ __('Teachers of the student can add praise or a concern.') }}</x-empty-state>
            @endforelse
            {{ $notes->links() }}
        </div>
    </div>
</x-layouts.app>
