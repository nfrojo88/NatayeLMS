<x-layouts.app :title="__('Staff attendance · :month', ['month' => $month->translatedFormat('F Y')])" :subtitle="trans_choice('{0} No school days yet this month.|{1} :count school day so far.|[2,*] :count school days so far.', $days)">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3 text-sm">
            <a href="{{ route('school.staff-attendance.index') }}" class="text-indigo-700 hover:underline">← {{ __('Today\'s register') }}</a>
            <form method="GET" class="flex items-end gap-2">
                <x-field :label="__('Month')" name="month" type="month" :value="$month->format('Y-m')" />
                <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
            </form>
        </div>
        <x-button variant="secondary" size="sm" :href="route('school.staff-attendance.month', ['month' => $month->format('Y-m'), 'print' => 1])">{{ __('Print') }}</x-button>
    </div>
    <x-table :headers="[__('Staff member'), __('Present'), __('Late'), __('Absent'), __('On leave'), __('Not marked'), __('Minutes late')]">
        @foreach ($rows as $row)
            <tr>
                <td class="px-4 py-2 font-medium text-slate-900">{{ $row['membership']->user->name }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $row['counts']['present'] }}</td>
                <td class="px-4 py-2 tabular-nums">@if ($row['counts']['late'] > 0)<x-badge color="amber">{{ $row['counts']['late'] }}</x-badge>@else 0 @endif</td>
                <td class="px-4 py-2 tabular-nums">@if ($row['counts']['absent'] > 0)<x-badge color="red">{{ $row['counts']['absent'] }}</x-badge>@else 0 @endif</td>
                <td class="px-4 py-2 tabular-nums">{{ $row['counts']['leave'] }}</td>
                <td class="px-4 py-2 tabular-nums text-slate-500">{{ $row['unmarked'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $row['minutesLate'] }}</td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.app>
