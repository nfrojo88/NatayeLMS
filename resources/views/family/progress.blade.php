<x-layouts.app :title="__(':name\'s progress report', ['name' => $student->first_name])">
    <p class="mb-4 text-sm text-slate-600">
        <a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a>
        @if ($report) · {{ $report['enrollment']->section->label() }} · {{ $report['term']->name }} @endif
    </p>
    @if ($report)
        @include('progress._report')
        <p class="text-sm text-slate-600">
            <a href="{{ route('family.meetings', $student) }}" class="text-indigo-700 hover:underline">{{ __('Book a meeting with a teacher') }}</a>
            · <a href="{{ route('family.behaviour', $student) }}" class="text-indigo-700 hover:underline">{{ __('Notes from teachers') }}</a>
        </p>
    @else
        <x-panel><p class="text-sm text-slate-600">{{ __(':name is not in a class this year, so there is no report yet.', ['name' => $student->first_name]) }}</p></x-panel>
    @endif
</x-layouts.app>
