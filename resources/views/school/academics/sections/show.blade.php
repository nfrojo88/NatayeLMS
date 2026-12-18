<x-layouts.app :title="$section->label().' · '.$section->academicYear->name">
    <div class="mb-6 flex flex-wrap items-center gap-4 text-sm">
        <a href="{{ route('school.academics.years.show', $section->academicYear) }}" class="text-indigo-700 hover:underline">← {{ $section->academicYear->name }}</a>
        <span class="text-slate-600">{{ $roster->count() }}{{ $section->capacity ? ' / '.$section->capacity : '' }} {{ __('students') }}</span>
        @if ($section->room) <span class="text-slate-600">{{ __('Room :room', ['room' => $section->room]) }}</span> @endif
        @can('timetable.view')
            <a href="{{ route('school.timetable.show', $section) }}" class="text-indigo-700 hover:underline">{{ __('Timetable') }}</a>
            <a href="{{ route('school.academics.sections.tests', $section) }}" class="text-indigo-700 hover:underline">{{ __('Test schedule') }}</a>
            @can('students.manage')
                <a href="{{ route('school.students.id-cards', $section) }}" class="text-indigo-700 hover:underline">{{ __('ID cards') }}</a>
            @endcan
        @endcan
        @can('students.view')
            <a href="{{ route('school.students.pickup-list', $section) }}" class="text-indigo-700 hover:underline">{{ __('Pickup list') }}</a>
        @endcan
        @can('students.manage')
            <a href="{{ route('school.students.promote', ['from_section_id' => $section->id]) }}" class="text-indigo-700 hover:underline">{{ __('Promote students') }}</a>
        @endcan
    </div>

    <div class="card mb-6 flex flex-wrap items-center gap-3 p-4 text-sm">
        <span class="font-medium">{{ __('Homeroom teacher') }}</span>
        @can('academics.manage')
            <form method="POST" action="{{ route('school.academics.sections.homeroom', $section) }}" class="flex items-center gap-2">
                @csrf @method('PUT')
                <select name="homeroom_membership_id" class="input px-2 py-1 text-sm" data-auto-submit aria-label="{{ __('Homeroom teacher') }}">
                    <option value="">{{ __('None yet') }}</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($section->homeroom_membership_id === $teacher->id)>{{ $teacher->user->name }}</option>
                    @endforeach
                </select>
                <noscript><button class="text-xs text-indigo-700">{{ __('Save') }}</button></noscript>
            </form>
            @error('homeroom_membership_id') <span class="text-red-600">{{ $message }}</span> @enderror
        @else
            <span>{{ $section->homeroomTeacher?->user?->name ?? __('None yet') }}</span>
        @endcan
        <span class="text-xs text-slate-500">{{ __('Follows the whole section: attendance in every subject, families and meetings.') }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Subjects and teachers')">
            @if ($offerings->isEmpty())
                <p class="mb-4 text-sm text-slate-500">{{ __('No subjects offered yet.') }}</p>
            @else
                <ul class="mb-4 divide-y divide-slate-100 text-sm">
                    @foreach ($offerings as $offering)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $offering->subject->name }}</span>
                                @if ($offering->term) <span class="text-slate-500">· {{ $offering->term->name }}</span> @endif
                            </span>
                            @can('academics.manage')
                                <span class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('school.academics.offerings.teacher', $offering) }}" class="flex items-center gap-1">
                                        @csrf @method('PUT')
                                        <select name="teacher_membership_id" class="input px-2 py-1 text-xs" data-auto-submit>
                                            <option value="">{{ __('No teacher') }}</option>
                                            @foreach ($teachers as $teacher)
                                                <option value="{{ $teacher->id }}" @selected($offering->teacher_membership_id === $teacher->id)>{{ $teacher->user->name }}</option>
                                            @endforeach
                                        </select>
                                        <noscript><button class="text-xs text-indigo-700">{{ __('Save') }}</button></noscript>
                                    </form>
                                    <form method="POST" action="{{ route('school.academics.offerings.destroy', $offering) }}">
                                        @csrf @method('DELETE')
                                        <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                    </form>
                                </span>
                            @else
                                <span class="text-slate-600">{{ $offering->teacher?->user->name ?? __('No teacher') }}</span>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('academics.manage')
                @if ($subjects->isEmpty())
                    <p class="text-sm text-slate-500">{!! __('Add :link first.', ['link' => '<a href="'.e(route('school.academics.subjects.index')).'" class="text-indigo-700 hover:underline">'.e(__('subjects')).'</a>']) !!}</p>
                @else
                    <form method="POST" action="{{ route('school.academics.offerings.store', $section) }}" class="grid gap-3 sm:grid-cols-3">
                        @csrf
                        <x-select :label="__('Subject')" name="subject_id" required>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </x-select>
                        <x-select :label="__('Term')" name="term_id" :placeholder="__('Whole year')">
                            @foreach ($section->academicYear->terms as $term)
                                <option value="{{ $term->id }}">{{ $term->name }}</option>
                            @endforeach
                        </x-select>
                        <x-select :label="__('Teacher')" name="teacher_membership_id" :placeholder="__('Assign later')">
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                            @endforeach
                        </x-select>
                        <div class="sm:col-span-3"><x-button>{{ __('Add subject') }}</x-button></div>
                    </form>
                @endif
            @endcan
        </x-panel>

        <x-panel :title="__('Students')">
            <x-slot:actions>
                <a href="{{ route('school.academics.sections.print', $section) }}" class="btn btn-secondary btn-sm">{{ __('Print class list') }}</a>
            </x-slot:actions>
            @if ($roster->isEmpty())
                <p class="text-sm text-slate-500">{{ __('No students enrolled in this section.') }}</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($roster as $enrollment)
                        <li class="flex justify-between py-1.5">
                            @can('students.view')
                                <a href="{{ route('school.students.show', $enrollment->student) }}" class="text-indigo-700 hover:underline">{{ $enrollment->student->fullName() }}</a>
                            @else
                                {{ $enrollment->student->fullName() }}
                            @endcan
                            <span class="font-medium tabular-nums tracking-tight text-xs text-slate-500">{{ $enrollment->student->admission_number }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
