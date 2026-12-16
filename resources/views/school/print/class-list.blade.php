<x-layouts.print
    :title="__('Class list') . ' · ' . $section->label()"
    :subtitle="$section->academicYear->name . ' · ' . trans_choice(':count student|:count students', $students->count(), ['count' => $students->count()])"
    :back="route('school.academics.sections.show', $section)">
    @if ($students->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No students are enrolled in this section.') }}</p>
    @else
        <table class="text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th class="w-8 px-1 py-1.5 text-center">#</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Admission number') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Gender') }}</th>
                    @if ($withContacts)
                        <th class="px-2 py-1.5 text-left">{{ __('Guardian') }}</th>
                        <th class="px-2 py-1.5 text-left">{{ __('Phone') }}</th>
                    @endif
                    <th class="w-1/4 px-2 py-1.5 text-left">{{ __('Notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    @php($guardian = $contacts->get($student->id))
                    <tr>
                        <td class="px-1 py-1.5 text-center tabular-nums">{{ $loop->iteration }}</td>
                        <td class="px-2 py-1.5">{{ $student->fullName() }}</td>
                        <td class="px-2 py-1.5 tabular-nums">{{ $student->admission_number }}</td>
                        <td class="px-2 py-1.5">{{ $student->gender ?? '' }}</td>
                        @if ($withContacts)
                            <td class="px-2 py-1.5">{{ $guardian?->full_name }}</td>
                            <td class="px-2 py-1.5 tabular-nums">{{ $guardian?->phone }}</td>
                        @endif
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($teachers->isNotEmpty())
        <h2 class="mt-6 text-sm font-bold">{{ __('Subjects and teachers') }}</h2>
        <table class="mt-2 text-xs">
            <tbody>
                @foreach ($teachers as $offering)
                    <tr>
                        <td class="w-1/2 px-2 py-1">{{ $offering->subject->name }}</td>
                        <td class="px-2 py-1">{{ $offering->teacher?->user->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layouts.print>
