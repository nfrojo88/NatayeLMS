<x-layouts.print :title="__('Staff attendance · :month', ['month' => $month->translatedFormat('F Y')])" :subtitle="trans_choice('{0} No school days yet this month.|{1} :count school day so far.|[2,*] :count school days so far.', $days)" :back="route('school.staff-attendance.month', ['month' => $month->format('Y-m')])">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                @foreach ([__('Staff member'), __('Present'), __('Late'), __('Absent'), __('On leave'), __('Not marked'), __('Minutes late')] as $h)
                    <th class="px-2 py-1.5 text-left">{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="px-2 py-1.5 font-semibold">{{ $row['membership']->user->name }}</td>
                    @foreach (['present', 'late', 'absent', 'leave'] as $k)
                        <td class="px-2 py-1.5 tabular-nums">{{ $row['counts'][$k] }}</td>
                    @endforeach
                    <td class="px-2 py-1.5 tabular-nums">{{ $row['unmarked'] }}</td>
                    <td class="px-2 py-1.5 tabular-nums">{{ $row['minutesLate'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-12 grid grid-cols-2 gap-10 text-xs text-slate-600">
        <p class="border-t border-slate-500 pt-1">{{ __('Prepared by') }}</p>
        <p class="border-t border-slate-500 pt-1">{{ __('Approved by') }}</p>
    </div>
</x-layouts.print>
