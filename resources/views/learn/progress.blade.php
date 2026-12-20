<x-layouts.app :title="__('My progress')">
    @if ($report)
        <p class="mb-4 text-sm text-slate-600">{{ $report['enrollment']->section->label() }} · {{ $report['term']->name }}</p>
        @include('progress._report')
    @else
        <x-panel><p class="text-sm text-slate-600">{{ __('You are not in a class this year, so there is no report yet.') }}</p></x-panel>
    @endif
</x-layouts.app>
