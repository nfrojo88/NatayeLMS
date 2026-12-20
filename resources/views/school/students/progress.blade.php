<x-layouts.app :title="__(':name\'s progress report', ['name' => $student->fullName()])">
    <p class="mb-4 text-sm text-slate-600">
        @can('students.view')<a href="{{ route('school.students.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a> · @endcan
        {{ __('Admission no. :number', ['number' => $student->admission_number]) }}
        @if ($report) · {{ $report['enrollment']->section->label() }} · {{ $report['term']->name }} @endif
    </p>
    @if ($report)
        @include('progress._report')
    @else
        <x-panel><p class="text-sm text-slate-600">{{ __('This student is not in a class this year.') }}</p></x-panel>
    @endif
</x-layouts.app>
