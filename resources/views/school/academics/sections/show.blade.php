<x-layouts.app :title="$section->label().' · '.$section->academicYear->name">
    <div class="mb-6 flex flex-wrap items-center gap-4 text-sm">
        <a href="{{ route('school.academics.years.show', $section->academicYear) }}" class="text-indigo-700 hover:underline">← {{ $section->academicYear->name }}</a>
        <span class="text-slate-600">{{ $roster->count() }}{{ $section->capacity ? ' / '.$section->capacity : '' }} students</span>
        @if ($section->room) <span class="text-slate-600">Room {{ $section->room }}</span> @endif
        @can('timetable.view')
            <a href="{{ route('school.timetable.show', $section) }}" class="text-indigo-700 hover:underline">Timetable</a>
        @endcan
        @can('students.manage')
            <a href="{{ route('school.students.promote', ['from_section_id' => $section->id]) }}" class="text-indigo-700 hover:underline">Promote students</a>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel title="Subjects and teachers">
            @if ($offerings->isEmpty())
                <p class="mb-4 text-sm text-slate-500">No subjects offered yet.</p>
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
                                        <select name="teacher_membership_id" class="rounded border border-slate-300 px-2 py-1 text-xs" onchange="this.form.submit()">
                                            <option value="">No teacher</option>
                                            @foreach ($teachers as $teacher)
                                                <option value="{{ $teacher->id }}" @selected($offering->teacher_membership_id === $teacher->id)>{{ $teacher->user->name }}</option>
                                            @endforeach
                                        </select>
                                        <noscript><button class="text-xs text-indigo-700">Save</button></noscript>
                                    </form>
                                    <form method="POST" action="{{ route('school.academics.offerings.destroy', $offering) }}">
                                        @csrf @method('DELETE')
                                        <button class="text-xs text-red-700 hover:underline">Remove</button>
                                    </form>
                                </span>
                            @else
                                <span class="text-slate-600">{{ $offering->teacher?->user->name ?? 'No teacher' }}</span>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('academics.manage')
                @if ($subjects->isEmpty())
                    <p class="text-sm text-slate-500">Add <a href="{{ route('school.academics.subjects.index') }}" class="text-indigo-700 hover:underline">subjects</a> first.</p>
                @else
                    <form method="POST" action="{{ route('school.academics.offerings.store', $section) }}" class="grid gap-3 sm:grid-cols-3">
                        @csrf
                        <x-select label="Subject" name="subject_id" required>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </x-select>
                        <x-select label="Term" name="term_id" placeholder="Whole year">
                            @foreach ($section->academicYear->terms as $term)
                                <option value="{{ $term->id }}">{{ $term->name }}</option>
                            @endforeach
                        </x-select>
                        <x-select label="Teacher" name="teacher_membership_id" placeholder="Assign later">
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                            @endforeach
                        </x-select>
                        <div class="sm:col-span-3"><x-button>Add subject</x-button></div>
                    </form>
                @endif
            @endcan
        </x-panel>

        <x-panel title="Students">
            @if ($roster->isEmpty())
                <p class="text-sm text-slate-500">No students enrolled in this section.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($roster as $enrollment)
                        <li class="flex justify-between py-1.5">
                            @can('students.view')
                                <a href="{{ route('school.students.show', $enrollment->student) }}" class="text-indigo-700 hover:underline">{{ $enrollment->student->fullName() }}</a>
                            @else
                                {{ $enrollment->student->fullName() }}
                            @endcan
                            <span class="font-mono text-xs text-slate-500">{{ $enrollment->student->admission_number }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
