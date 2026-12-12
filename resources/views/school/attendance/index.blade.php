<x-layouts.app :title="__('Attendance')">
    @can('attendance.approve')
        <p class="mb-2 text-sm"><a href="{{ route('school.absence-notes.index') }}" class="text-indigo-700 hover:underline">{{ __('Absence notes') }}</a></p>
    @endcan
    @if ($awaitingApproval > 0)
        <p class="mb-4 text-sm">
            <a href="{{ route('school.attendance.index', ['status' => 'submitted']) }}" class="text-indigo-700 hover:underline">
                {{ trans_choice(':count register awaiting approval|:count registers awaiting approval', $awaitingApproval) }}
            </a>
        </p>
    @endif

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <x-field :label="__('Date')" name="date" type="date" :value="$date?->toDateString()" :max="$today->toDateString()" />
        <x-select :label="__('Status')" name="status" :placeholder="__('Any status')">
            @foreach (\App\Domains\Attendance\Enums\AttendanceSessionStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </x-select>
        <x-button>{{ __('Filter') }}</x-button>
        <a href="{{ route('school.attendance.index', ['date' => $today->toDateString()]) }}" class="py-2 text-sm text-indigo-700 hover:underline">{{ __('Today') }}</a>
    </form>

    @if ($sessions->isEmpty())
        <x-empty-state :title="__('No attendance found')">{{ __('Teachers take attendance from their class pages.') }}</x-empty-state>
    @else
        <x-table :headers="[__('Date'), __('Class'), __('Recorded by'), __('Students'), __('Absent'), __('Late'), __('Status')]">
            @foreach ($sessions as $session)
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('school.attendance.show', $session) }}" class="text-indigo-700 hover:underline">{{ $session->attendance_date->translatedFormat('M j, Y') }}</a></td>
                    <td class="px-4 py-2">{{ $session->offering->label() }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $session->recordedBy?->user->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $session->records_count }}</td>
                    <td class="px-4 py-2">{{ $session->absent_count }}</td>
                    <td class="px-4 py-2">{{ $session->late_count }}</td>
                    <td class="px-4 py-2"><x-badge :color="$session->status->color()">{{ $session->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-table>
        <div class="mt-4">{{ $sessions->links() }}</div>
    @endif
</x-layouts.app>
