<x-layouts.app :title="__('Attendance').' · '.$session->offering->label()">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('school.classes.show', $session->offering) }}" class="text-indigo-700 hover:underline">← {{ $session->offering->label() }}</a>
        <span>{{ $session->attendance_date->translatedFormat('l, F j, Y') }}</span>
        <x-badge :color="$session->status->color()">{{ $session->status->label() }}</x-badge>
        <span>{{ __('Recorded by :name', ['name' => $session->recordedBy?->user->name ?? '—']) }}{{ $session->submitted_at ? ', '.__('submitted :time', ['time' => $currentSchool->local($session->submitted_at, 'M j, H:i')]) : '' }}</span>
        @if ($session->approved_at)
            <span>{{ __('Approved by :name', ['name' => $session->approvedBy?->user->name ?? '—']) }}, {{ $currentSchool->local($session->approved_at, 'M j, H:i') }}</span>
        @endif
        @can('attendance.approve')
            @if ($session->status === \App\Domains\Attendance\Enums\AttendanceSessionStatus::Submitted)
                <form method="POST" action="{{ route('school.attendance.approve', $session) }}">
                    @csrf
                    <x-button>{{ __('Approve') }}</x-button>
                </form>
            @endif
        @endcan
    </div>

    @if ($session->isDraft())
        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('This register is still a draft and has not been submitted.') }}</p>
    @endif

    <x-table :headers="[__('Student'), __('Status'), __('Minutes late'), __('Remarks'), __('History')]">
        @foreach ($records as $record)
            <tr class="align-top">
                <td class="px-4 py-2">
                    <span class="font-medium">{{ $record->student->fullName() }}</span>
                    @if ($health->has($record->student_id))
                        <a href="{{ route('school.students.health', $record->student_id) }}" class="ml-1 inline-flex" title="{{ __('Allergy or medical condition: open the health information') }}"><x-badge color="red">{{ __('Health') }}</x-badge></a>
                    @endif
                    <span class="block font-medium tabular-nums tracking-tight text-xs text-slate-500">{{ $record->student->admission_number }}</span>
                </td>
                <td class="px-4 py-2"><x-badge :color="$record->status->color()">{{ $record->status->label() }}</x-badge></td>
                <td class="px-4 py-2">{{ $record->minutes_late ?? '—' }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $record->remarks ?? '—' }}</td>
                <td class="px-4 py-2 text-xs text-slate-600">
                    @foreach ($record->changeLogs as $log)
                        <p>{{ $log->old_status->label() }} → {{ $log->new_status->label() }} · {{ $log->reason }}
                            <span class="text-slate-400">({{ $log->changedBy?->name ?? '—' }}, {{ $currentSchool->local($log->changed_at, 'M j, H:i') }})</span></p>
                    @endforeach
                    @can('attendance.approve')
                        @unless ($session->isDraft())
                            <details class="mt-1">
                                <summary class="cursor-pointer text-indigo-700">{{ __('Correct') }}</summary>
                                <form method="POST" action="{{ route('school.attendance.correct', $record) }}" class="mt-2 space-y-2">
                                    @csrf @method('PUT')
                                    <select name="status" class="input px-2 py-1 text-sm">
                                        @foreach (\App\Domains\Attendance\Enums\AttendanceStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected($record->status === $status)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" name="minutes_late" min="0" max="600" value="{{ $record->minutes_late }}" placeholder="{{ __('Minutes late') }}" class="input w-28 px-2 py-1 text-sm">
                                    <input type="text" name="remarks" maxlength="255" value="{{ $record->remarks }}" placeholder="{{ __('Remarks') }}" class="input w-full px-2 py-1 text-sm">
                                    <input type="text" name="reason" maxlength="255" required placeholder="{{ __('Reason for the change (required)') }}" class="input w-full px-2 py-1 text-sm">
                                    <button class="btn btn-primary btn-sm">{{ __('Save correction') }}</button>
                                </form>
                            </details>
                        @endunless
                    @endcan
                </td>
            </tr>
        @endforeach
    </x-table>
    @error('reason') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    @error('status') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</x-layouts.app>
