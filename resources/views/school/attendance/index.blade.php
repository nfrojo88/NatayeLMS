<x-layouts.app title="Attendance">
    @if ($awaitingApproval > 0)
        <p class="mb-4 text-sm">
            <a href="{{ route('school.attendance.index', ['status' => 'submitted']) }}" class="text-indigo-700 hover:underline">
                {{ $awaitingApproval }} {{ Str::plural('register', $awaitingApproval) }} awaiting approval
            </a>
        </p>
    @endif

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <x-field label="Date" name="date" type="date" :value="$date?->toDateString()" :max="$today->toDateString()" />
        <x-select label="Status" name="status" placeholder="Any status">
            @foreach (\App\Domains\Attendance\Enums\AttendanceSessionStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </x-select>
        <x-button>Filter</x-button>
        <a href="{{ route('school.attendance.index', ['date' => $today->toDateString()]) }}" class="py-2 text-sm text-indigo-700 hover:underline">Today</a>
    </form>

    @if ($sessions->isEmpty())
        <x-empty-state title="No attendance found">Teachers take attendance from their class pages.</x-empty-state>
    @else
        <x-table :headers="['Date', 'Class', 'Recorded by', 'Students', 'Absent', 'Late', 'Status']">
            @foreach ($sessions as $session)
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('school.attendance.show', $session) }}" class="text-indigo-700 hover:underline">{{ $session->attendance_date->format('M j, Y') }}</a></td>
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
