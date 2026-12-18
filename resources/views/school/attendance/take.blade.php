<x-layouts.app :title="__('Attendance').' · '.$offering->label()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <p class="text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->label() }}</a></p>
        <form method="GET" class="flex items-end gap-2">
            <x-field :label="__('Date')" name="date" type="date" :value="$date->toDateString()" :max="$today->toDateString()" />
            <button class="btn btn-secondary">{{ __('Change') }}</button>
        </form>
    </div>

    @if ($noClasses)
        <x-empty-state :title="__('No classes on this day')">{{ __(':event (:dates). Attendance is not taken.', ['event' => $noClasses->title, 'dates' => $noClasses->dateLabel()]) }}</x-empty-state>
    @elseif ($students->isEmpty())
        <x-empty-state :title="__('No students')">{{ __('No students are enrolled in :section.', ['section' => $offering->section->label()]) }}</x-empty-state>
    @else
        <form method="POST" action="{{ route('school.classes.attendance.store', $offering) }}">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $date->toDateString() }}">

            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                <p class="text-slate-600">
                    {{ $date->translatedFormat('l, F j, Y') }} ·
                    {{ $session ? __('Draft saved :time', ['time' => $session->updated_at->diffForHumans()]) : __('Not started') }}
                </p>
                <button type="button" class="text-indigo-700 hover:underline"
                    data-check-all="present">{{ __('Mark everyone present') }}</button>
            </div>

            @error('attendance_date') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror
            @error('marks') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror

            <x-table :headers="[__('Student'), __('Status'), __('Minutes late'), __('Remarks')]">
                @foreach ($students as $student)
                    @php($record = $records->get($student->id))
                    @php($note = $notes->get($student->id))
                    @php($current = old("marks.{$student->id}.status", $record?->status->value ?? ($note?->status === \App\Domains\Attendance\Enums\AbsenceNoteStatus::Approved ? 'excused' : null)))
                    <tr @if ($note?->status === \App\Domains\Attendance\Enums\AbsenceNoteStatus::Approved) data-keep-status @endif>
                        <td class="px-4 py-2">
                            <span class="font-medium">{{ $student->fullName() }}</span>
                            @if ($health->has($student->id))
                                <a href="{{ route('school.students.health', $student) }}" class="ml-1 inline-flex" title="{{ __('Allergy or medical condition: open the health information') }}"><x-badge color="red">{{ __('Health') }}</x-badge></a>
                            @endif
                            <span class="block font-medium tabular-nums tracking-tight text-xs text-slate-500">{{ $student->admission_number }}</span>
                            @if ($note)
                                <x-badge :color="$note->status->color()">{{ $note->isPending() ? __('Absence reported: :reason', ['reason' => $note->reason->label()]) : __('Absence note: :reason', ['reason' => $note->reason->label()]) }}</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex flex-wrap gap-3">
                                @foreach (\App\Domains\Attendance\Enums\AttendanceStatus::cases() as $status)
                                    <label class="inline-flex items-center gap-1">
                                        <input type="radio" name="marks[{{ $student->id }}][status]" value="{{ $status->value }}" @checked($current === $status->value)>
                                        {{ $status->label() }}
                                    </label>
                                @endforeach
                            </div>
                            @error("marks.{$student->id}.status") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        </td>
                        <td class="px-4 py-2">
                            <input type="number" min="0" max="600" name="marks[{{ $student->id }}][minutes_late]"
                                value="{{ old("marks.{$student->id}.minutes_late", $record?->minutes_late) }}"
                                class="w-20 input px-2 py-1 text-sm">
                            @error("marks.{$student->id}.minutes_late") <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        </td>
                        <td class="px-4 py-2">
                            <input type="text" maxlength="255" name="marks[{{ $student->id }}][remarks]"
                                value="{{ old("marks.{$student->id}.remarks", $record?->remarks) }}"
                                class="w-full input px-2 py-1 text-sm">
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-button name="action" value="submit">{{ __('Submit attendance') }}</x-button>
                <button type="submit" name="action" value="save" class="btn btn-secondary">{{ __('Save draft') }}</button>
                <span class="text-xs text-slate-500">{{ __('After submitting, changes need an approver and a reason.') }}</span>
            </div>
        </form>
    @endif
</x-layouts.app>
