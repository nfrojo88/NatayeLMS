<x-layouts.print :title="__(':name\'s progress report', ['name' => $student->fullName()])"
                 :subtitle="$report ? $report['enrollment']->section->label().' · '.$report['term']->name.' · '.__('Printed :date', ['date' => $school->today()->translatedFormat('M j, Y')]) : null"
                 :back="$back">
    @if ($report)
        @include('progress._report', ['print' => true])
    @endif
</x-layouts.print>
