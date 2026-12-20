<x-layouts.app :title="__('My attendance')" :subtitle="$month->translatedFormat('F Y')">
    @if ($selfCheckIn)
        <x-panel :title="__('Today')" class="mb-6">
            @include('school.staff-attendance._check-in')
            <p class="mt-2 text-xs text-slate-500">{{ __('School starts at :time. The office can correct your record.', ['time' => $startTime]) }}</p>
        </x-panel>
    @endif
    <form method="GET" class="mb-4 flex items-end gap-2">
        <x-field :label="__('Month')" name="month" type="month" :value="$month->format('Y-m')" />
        <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
    </form>
    <x-table :headers="[__('Day'), __('Status'), __('Arrived'), __('Left'), __('Note')]">
        @forelse ($records as $record)
            <tr>
                <td class="px-4 py-2">{{ $record->date->translatedFormat('D, M j') }}</td>
                <td class="px-4 py-2"><x-badge :color="$record->status->color()">{{ $record->status->label() }}</x-badge></td>
                <td class="px-4 py-2 tabular-nums">{{ $record->arrived_at ?? '—' }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $record->left_at ?? '—' }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $record->note }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('Nothing recorded this month.') }}</td></tr>
        @endforelse
    </x-table>
</x-layouts.app>
