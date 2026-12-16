@php($max = rtrim(rtrim((string) $assessment->max_score, '0'), '.'))
<x-layouts.print
    :title="__('Mark sheet') . ' · ' . $assessment->title"
    :subtitle="collect([$offering->label(), $assessment->term?->name, __('Out of :max', ['max' => $max])])->filter()->implode(' · ')"
    :back="route('school.assessments.show', $assessment)">
    @if ($students->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No students are enrolled in this class.') }}</p>
    @else
        <table class="text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th class="w-8 px-1 py-1.5 text-center">#</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Admission number') }}</th>
                    <th class="w-28 px-2 py-1.5 text-center">{{ __('Score') }} / {{ $max }}</th>
                    <th class="w-1/3 px-2 py-1.5 text-left">{{ __('Remarks') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    <tr>
                        <td class="px-1 py-2 text-center tabular-nums">{{ $loop->iteration }}</td>
                        <td class="px-2 py-2">{{ $student->fullName() }}</td>
                        <td class="px-2 py-2 tabular-nums">{{ $student->admission_number }}</td>
                        <td></td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex flex-wrap justify-between gap-6 text-xs text-slate-700">
            <p>{{ __('Enter the marks in Nataye when you are back online.') }}</p>
            <p class="whitespace-nowrap">{{ __('Teacher\'s signature') }}: ____________________</p>
        </div>
    @endif
</x-layouts.print>
