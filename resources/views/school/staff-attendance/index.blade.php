@php use App\Domains\StaffAttendance\StaffAttendanceStatus; @endphp
<x-layouts.app :title="__('Staff attendance')" :subtitle="$day->translatedFormat('l, M j, Y')">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex items-end gap-2">
            <x-field :label="__('Day')" name="date" type="date" :value="$day->toDateString()" max="{{ $today->toDateString() }}" />
            <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
        </form>
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach (['present' => 'green', 'late' => 'amber', 'absent' => 'red', 'leave' => 'indigo'] as $key => $color)
                <x-badge :color="$color">{{ StaffAttendanceStatus::from($key)->label() }} · {{ $counts[$key] ?? 0 }}</x-badge>
            @endforeach
            <x-badge>{{ __('Not marked') }} · {{ $counts['unmarked'] ?? 0 }}</x-badge>
            <a href="{{ route('school.staff-attendance.month', ['month' => $day->format('Y-m')]) }}" class="text-indigo-700 hover:underline">{{ __('Month summary') }} →</a>
        </div>
    </div>
    @error('date') <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</div> @enderror

    @if ($closed)
        <x-empty-state icon="calendar" :title="__('The school is closed on this day')">{{ $closed->title }}</x-empty-state>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @if (($counts['unmarked'] ?? 0) > 0)
                    <form method="POST" action="{{ route('school.staff-attendance.present-rest') }}" class="mb-3">
                        @csrf
                        <input type="hidden" name="date" value="{{ $day->toDateString() }}">
                        <x-button variant="secondary" size="sm">{{ __('Mark everyone not marked as present') }}</x-button>
                    </form>
                @endif
                <form method="POST" action="{{ route('school.staff-attendance.save') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="date" value="{{ $day->toDateString() }}">
                    <x-table :headers="[__('Staff member'), __('Status'), __('Arrived'), __('Note')]">
                        @foreach ($rows as ['membership' => $m, 'record' => $record, 'leave' => $leave])
                            <tr class="align-top">
                                <td class="px-4 py-2">
                                    <span class="font-medium text-slate-900">{{ $m->user->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $m->roles->pluck('name')->map(fn ($n) => __($n))->join(', ') }}</span>
                                </td>
                                <td class="px-4 py-2">
                                    @if ($leave)
                                        <x-badge color="indigo">{{ __('On leave') }}</x-badge>
                                        <span class="block text-xs text-slate-500">{{ $leave->reason->label() }}</span>
                                    @else
                                        <div class="flex flex-wrap gap-x-3 gap-y-1 text-sm">
                                            @foreach (StaffAttendanceStatus::choosable() as $status)
                                                <label class="flex items-center gap-1"><input type="radio" name="rows[{{ $m->id }}][status]" value="{{ $status->value }}" @checked($record?->status === $status) class="border-slate-300"> {{ $status->label() }}</label>
                                            @endforeach
                                        </div>
                                        @if ($record?->self_checked_in)
                                            <span class="text-xs text-slate-500">{{ __('Checked in themselves') }}@if ($record->left_at) · {{ __('left :time', ['time' => $record->left_at]) }}@endif</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-2">
                                    @unless ($leave)
                                        <input type="time" name="rows[{{ $m->id }}][arrived_at]" value="{{ $record?->arrived_at }}" class="input w-36 py-1 text-sm" aria-label="{{ __('Arrived') }}">
                                    @endunless
                                </td>
                                <td class="px-4 py-2">
                                    @unless ($leave)
                                        <input type="text" name="rows[{{ $m->id }}][note]" value="{{ $record?->note }}" maxlength="200" class="input py-1 text-sm" aria-label="{{ __('Note') }}">
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                    <div class="mt-4"><x-button>{{ __('Save register') }}</x-button></div>
                </form>
            </div>

            <x-panel :title="__('Self check-in')">
                <form method="POST" action="{{ route('school.staff-attendance.settings') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="staff_check_in" value="1" @checked($selfCheckIn) class="rounded border-slate-300"> {{ __('Staff can check themselves in') }}</label>
                    <x-field :label="__('School starts at')" name="staff_start_time" type="time" required :value="$startTime" :hint="__('Checking in after this time counts as late.')" />
                    <p class="text-xs text-slate-500">{{ __('Staff check in from their dashboard. You can correct any record here.') }}</p>
                    <x-button variant="secondary">{{ __('Save') }}</x-button>
                </form>
            </x-panel>
        </div>
    @endif
</x-layouts.app>
