@php
    [$title, $description, $available] = $definition;
    $query = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    unset($query['format']);
@endphp
<x-layouts.app :title="$title">
    <p class="mb-4 text-sm"><a href="{{ route('school.reports.index') }}" class="text-indigo-700 hover:underline">← {{ __('Reports') }}</a> <span class="ml-2 text-slate-600">{{ $description }}</span></p>

    @if ($available !== [])
        <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
            @if (in_array('from', $available))
                <x-field :label="__('From')" name="from" type="date" :value="$filters['from'] ?? $period[0]->toDateString()" />
                <x-field :label="__('To')" name="to" type="date" :value="$filters['to'] ?? $period[1]->toDateString()" />
            @endif
            @if (in_array('term', $available))
                <x-select :label="__('Term')" name="term_id" :placeholder="__('Current term')">
                    @foreach ($terms as $term)
                        <option value="{{ $term->id }}" @selected(($filters['term_id'] ?? null) == $term->id)>{{ $term->name }}</option>
                    @endforeach
                </x-select>
            @endif
            @if (in_array('section', $available))
                <x-select :label="__('Section')" name="section_id" :placeholder="__('All sections')">
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected(($filters['section_id'] ?? null) == $section->id)>{{ $section->label() }}</option>
                    @endforeach
                </x-select>
            @endif
            @if (in_array('student', $available))
                <x-select :label="__('Student')" name="student_id" :placeholder="__('Choose a student')">
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(($filters['student_id'] ?? null) == $student->id)>{{ $student->fullName() }} ({{ $student->admission_number }})</option>
                    @endforeach
                </x-select>
            @endif
            @if (in_array('threshold', $available))
                <x-field :label="__('Below (%)')" name="threshold" type="number" min="1" max="100" :value="$filters['threshold'] ?? 90" class="w-24" />
            @endif
            @if (in_array('action', $available))
                <x-field :label="__('Action contains')" name="action" :value="$filters['action'] ?? null" :placeholder="__('e.g. corrected')" />
            @endif
            <x-button>{{ __('Show') }}</x-button>
        </form>
    @endif

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">{{ $table->subtitle }}</p>
        <div class="flex gap-4 text-sm">
            <a href="{{ route('school.reports.show', [$key, ...$query, 'format' => 'csv']) }}" class="text-indigo-700 hover:underline">{{ __('Download CSV') }}</a>
            <a href="{{ route('school.reports.show', [$key, ...$query, 'format' => 'pdf']) }}" class="text-indigo-700 hover:underline">{{ __('Download PDF') }}</a>
        </div>
    </div>

    @if ($table->rows === [])
        <x-empty-state :title="__('Nothing to show')">{{ __('No data matches these filters.') }}</x-empty-state>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>@foreach ($table->columns as $column)<th class="px-4 py-2 font-medium">{{ $column }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($table->rows as $row)
                        <tr>@foreach ($row as $cell)<td class="px-4 py-2 {{ is_numeric($cell) ? 'tabular-nums' : '' }}">{{ $cell ?? '—' }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
                @if ($table->totals)
                    <tfoot class="bg-slate-50 font-medium">
                        <tr>@foreach ($table->totals as $cell)<td class="px-4 py-2 tabular-nums">{{ $cell }}</td>@endforeach</tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endif

    @foreach ($table->notes as $note)
        <p class="mt-2 text-xs text-slate-500">{{ $note }}</p>
    @endforeach
</x-layouts.app>
