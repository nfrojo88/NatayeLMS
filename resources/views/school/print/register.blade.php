@php($locale = app()->getLocale())
<x-layouts.print landscape
    :title="__('Attendance register') . ' · ' . $month->locale($locale)->translatedFormat('F Y')"
    :subtitle="$offering->label() . ' · ' . __('Teacher: :name', ['name' => $offering->teacher?->user->name ?? '—'])"
    :back="route('school.classes.show', $offering)">
    <x-slot:toolbar>
        <a href="{{ route('school.classes.print.register', [$offering, 'month' => $previous]) }}" class="btn btn-secondary btn-sm">← {{ __('Previous month') }}</a>
        <a href="{{ route('school.classes.print.register', [$offering, 'month' => $next]) }}" class="btn btn-secondary btn-sm">{{ __('Next month') }} →</a>
    </x-slot:toolbar>

    @if ($students->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No students are enrolled in this class.') }}</p>
    @elseif ($days->isEmpty())
        <p class="text-sm text-slate-600">{{ __('This class has no school days in this month (outside the academic year, or only holidays and closures).') }}</p>
    @else
        <table class="text-[11px]">
            <thead>
                <tr class="bg-slate-100">
                    <th class="w-7 px-1 py-1 text-center">#</th>
                    <th class="min-w-44 px-2 py-1 text-left">{{ __('Student') }}</th>
                    @foreach ($days as $day)
                        <th class="w-8 px-0.5 py-1 text-center font-semibold leading-tight">
                            <span class="block">{{ $day->format('j') }}</span>
                            <span class="block font-normal text-slate-600">{{ $day->locale($locale)->translatedFormat('D') }}</span>
                        </th>
                    @endforeach
                    <th class="w-10 px-1 py-1 text-center">{{ __('Absent') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    <tr>
                        <td class="px-1 py-2.5 text-center tabular-nums">{{ $loop->iteration }}</td>
                        <td class="px-2 py-1.5">{{ $student->fullName() }} <span class="text-slate-500">· {{ $student->admission_number }}</span></td>
                        @foreach ($days as $day)
                            <td></td>
                        @endforeach
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 flex flex-wrap justify-between gap-6 text-xs text-slate-700">
            <p>{{ __('Write P (present), A (absent), L (late) or E (excused). Enter the marks in Nataye when you are back online.') }}</p>
            <p class="whitespace-nowrap">{{ __('Teacher\'s signature') }}: ____________________</p>
        </div>
    @endif
</x-layouts.print>
