@php use App\Domains\Fees\Fees; @endphp
<x-layouts.print :title="__('Who owes fees')" :subtitle="collect([$gradeId ? $grades->firstWhere('id', $gradeId)?->name : __('Every grade'), $overdueOnly ? __('Only overdue') : null, trans_choice('{0} No students|{1} :count student|[2,*] :count students', $students->count())])->filter()->join(' · ')" :back="route('school.fees.owing', array_filter(['grade' => $gradeId, 'overdue' => $overdueOnly ? 1 : null]))">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Class') }}</th>
                <th class="px-2 py-1.5 text-right">{{ __('Owes') }}</th>
                <th class="px-2 py-1.5 text-right">{{ __('Overdue') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Parent\'s phone') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $student)
                @php($b = $balances[$student->id])
                <tr class="align-top">
                    <td class="px-2 py-1.5 font-semibold">{{ $student->fullName() }}<span class="block font-normal text-slate-500">{{ $student->admission_number }}</span></td>
                    <td class="px-2 py-1.5">{{ $student->activeEnrollment?->section?->label() ?? '—' }}</td>
                    <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($b['balance']) }}</td>
                    <td class="px-2 py-1.5 text-right tabular-nums">{{ $b['overdue'] > 0 ? number_format($b['overdue']) : '—' }}</td>
                    <td class="px-2 py-1.5 tabular-nums">
                        @foreach ($student->guardianLinks->sortByDesc('is_primary')->take(2) as $link)
                            <span class="block">{{ $link->guardian->full_name }} · {{ $link->guardian->phone }}</span>
                        @endforeach
                    </td>
                </tr>
            @endforeach
            <tr class="font-semibold">
                <td class="px-2 py-1.5" colspan="2">{{ __('Total (Birr)') }}</td>
                <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($students->sum(fn ($s) => $balances[$s->id]['balance'])) }}</td>
                <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($students->sum(fn ($s) => $balances[$s->id]['overdue'])) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</x-layouts.print>
