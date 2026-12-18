@php
    $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1);
@endphp
<x-layouts.print
    :title="__('Transcript') . ' · ' . $student->fullName()"
    :subtitle="__('Academic record from published results')"
    :back="route('school.students.show', $student)">
    <table class="text-xs">
        <tbody>
            <tr>
                <th class="w-1/5 bg-slate-100 px-2 py-1.5 text-left">{{ __('Name') }}</th>
                <td class="px-2 py-1.5">{{ $student->fullName() }}</td>
                <th class="w-1/5 bg-slate-100 px-2 py-1.5 text-left">{{ __('Admission number') }}</th>
                <td class="px-2 py-1.5 tabular-nums">{{ $student->admission_number }}</td>
            </tr>
            <tr>
                <th class="bg-slate-100 px-2 py-1.5 text-left">{{ __('Date of birth') }}</th>
                <td class="px-2 py-1.5 tabular-nums">{{ $student->date_of_birth?->format('M j, Y') ?? '—' }}</td>
                <th class="bg-slate-100 px-2 py-1.5 text-left">{{ __('Admission date') }}</th>
                <td class="px-2 py-1.5 tabular-nums">{{ $student->admission_date?->format('M j, Y') ?? '—' }}</td>
            </tr>
            <tr>
                <th class="bg-slate-100 px-2 py-1.5 text-left">{{ __('Gender') }}</th>
                <td class="px-2 py-1.5">{{ $student->gender ?? '—' }}</td>
                <th class="bg-slate-100 px-2 py-1.5 text-left">{{ __('Status') }}</th>
                <td class="px-2 py-1.5">{{ $student->status?->label() ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    @forelse ($years as $y)
        <section class="mt-6" style="break-inside: avoid">
            <h2 class="text-sm font-bold">{{ $y['year']->name }}@if ($y['section']) · {{ $y['section'] }}@endif</h2>
            @if ($y['subjects']->isEmpty())
                <p class="mt-1 text-xs text-slate-600">{{ __('No published results for this year.') }}</p>
            @else
                <table class="mt-2 text-xs">
                    <thead>
                        <tr class="bg-slate-100">
                            <th class="px-2 py-1.5 text-left">{{ __('Subject') }}</th>
                            @foreach ($y['terms'] as $term)
                                <th class="px-2 py-1.5 text-right">{{ $term->name }}</th>
                            @endforeach
                            <th class="px-2 py-1.5 text-right">{{ __('Year') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($y['subjects'] as $subject)
                            <tr>
                                <td class="px-2 py-1">{{ $subject['name'] }}</td>
                                @foreach ($y['terms'] as $term)
                                    @php($r = $subject['terms'][$term->id] ?? null)
                                    <td class="px-2 py-1 text-right tabular-nums">{{ $r === null ? '—' : $pct($r['percentage']) . ($r['grade'] ? ' (' . $r['grade'] . ')' : '') }}</td>
                                @endforeach
                                <td class="px-2 py-1 text-right tabular-nums">{{ $pct($subject['average']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-slate-50 font-semibold">
                            <td class="px-2 py-1">{{ __('Average') }}</td>
                            @foreach ($y['terms'] as $term)
                                <td class="px-2 py-1 text-right tabular-nums">{{ $pct($y['termAverages'][$term->id] ?? null) }}</td>
                            @endforeach
                            <td class="px-2 py-1 text-right tabular-nums">{{ $pct($y['average']) }}</td>
                        </tr>
                        @if (collect($y['conduct'])->filter()->isNotEmpty())
                            <tr>
                                <td class="px-2 py-1">{{ __('Conduct') }}</td>
                                @foreach ($y['terms'] as $term)
                                    <td class="px-2 py-1 text-right">{{ $y['conduct'][$term->id] ?? '—' }}</td>
                                @endforeach
                                <td></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @endif
            <p class="mt-1.5 text-xs">
                <span class="font-semibold">{{ __('Decision') }}:</span>
                {{ $y['decision']?->outcome->label() ?? __('Not decided') }}@if ($y['decision']?->note) — {{ $y['decision']->note }}@endif
            </p>
        </section>
    @empty
        <p class="mt-6 text-sm text-slate-600">{{ __('This student has no enrollments or published results yet.') }}</p>
    @endforelse

    <p class="mt-6 text-[11px] text-slate-600">
        {{ __('Scores are percentages from published results; the yearly average is the mean of the term averages. Conduct: A Excellent, B Very good, C Good, D Needs improvement.') }}
    </p>

    <div class="mt-10 grid grid-cols-3 gap-6 text-xs">
        <p class="border-t border-slate-500 pt-1">{{ __('Registrar') }}</p>
        <p class="border-t border-slate-500 pt-1">{{ __('Principal') }}</p>
        <p class="border-t border-slate-500 pt-1">{{ __('School stamp') }} · {{ __('Issued :date', ['date' => $issued->format('M j, Y')]) }}</p>
    </div>
</x-layouts.print>
