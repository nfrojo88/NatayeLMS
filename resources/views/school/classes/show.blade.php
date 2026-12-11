<x-layouts.app :title="$offering->label()">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('school.classes.index') }}" class="text-indigo-700 hover:underline">← Classes</a>
        <span>{{ $offering->academicYear->name }}</span>
        <span>Teacher: {{ $offering->teacher?->user->name ?? 'not assigned' }}</span>
        <span>{{ $rosterCount }} {{ Str::plural('student', $rosterCount) }}</span>
        @can('timetable.view')
            <a href="{{ route('school.timetable.show', $offering->section) }}" class="text-indigo-700 hover:underline">Timetable</a>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @can('viewAttendance', $offering)
            <x-panel title="Attendance">
                @can('recordAttendance', $offering)
                    <form method="GET" action="{{ route('school.classes.attendance', $offering) }}" class="mb-4 flex flex-wrap items-end gap-3">
                        <x-field label="Date" name="date" type="date" :value="$today->toDateString()" :max="$today->toDateString()" />
                        <x-button>Take attendance</x-button>
                    </form>
                @endcan

                @if ($sessions->isEmpty())
                    <p class="text-sm text-slate-500">No attendance recorded yet.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($sessions as $session)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ $session->isDraft() ? route('school.classes.attendance', [$offering, 'date' => $session->attendance_date->toDateString()]) : route('school.attendance.show', $session) }}"
                                   class="text-indigo-700 hover:underline">{{ $session->attendance_date->format('D, M j') }}</a>
                                <span class="text-slate-500">{{ $session->absent_count }} absent</span>
                                <x-badge :color="$session->status->color()">{{ $session->status->label() }}</x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        @endcan

        @can('teach', $offering)
            <x-panel title="Course">
                @if ($offering->courseSection)
                    @php($course = $offering->courseSection->course)
                    <p class="text-sm">
                        <a href="{{ route('school.courses.show', $course) }}" class="font-medium text-indigo-700 hover:underline">{{ $course->title }}</a>
                        <x-badge :color="$course->status->color()" class="ml-2">{{ $course->status->label() }}</x-badge>
                    </p>
                @else
                    <p class="mb-4 text-sm text-slate-600">This class has no course yet. Create one to publish lessons for its students.</p>
                    <form method="POST" action="{{ route('school.classes.course.store', $offering) }}" class="space-y-4">
                        @csrf
                        @if ($sharedCourses->isNotEmpty())
                            <x-select label="Course" name="course_id" placeholder="Create a new course">
                                @foreach ($sharedCourses as $course)
                                    <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>Use “{{ $course->title }}” (shared)</option>
                                @endforeach
                            </x-select>
                        @endif
                        <x-field label="New course title" name="title" :placeholder="$offering->subject->name.' · '.$offering->section->grade->name" />
                        <x-button>Set up course</x-button>
                    </form>
                @endif
            </x-panel>
        @endcan

        @can('manageAssignments', $offering)
            <x-panel title="Assignments">
                @forelse ($assignments as $assignment)
                    <p class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <a href="{{ route('school.assignments.show', $assignment) }}" class="text-indigo-700 hover:underline">{{ $assignment->title }}</a>
                        <span class="flex items-center gap-2 text-slate-500">{{ $assignment->submissions_count }} {{ Str::plural('submission', $assignment->submissions_count) }}
                            <x-badge :color="$assignment->status->color()">{{ $assignment->status->label() }}</x-badge></span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">No assignments yet.</p>
                @endforelse
                <a href="{{ route('school.classes.assignments.create', $offering) }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">New assignment</a>
            </x-panel>
        @endcan

        @can('manageAssessments', $offering)
            <x-panel title="Tests and quizzes">
                @forelse ($assessments as $assessment)
                    <p class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <a href="{{ route('school.assessments.show', $assessment) }}" class="text-indigo-700 hover:underline">{{ $assessment->title }}</a>
                        <span class="flex items-center gap-2 text-slate-500">{{ $assessment->term->name }} · {{ $assessment->delivery->label() }}
                            <x-badge :color="$assessment->status->color()">{{ $assessment->status->label() }}</x-badge></span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">No assessments yet.</p>
                @endforelse
                <div class="mt-4 flex gap-4 text-sm">
                    <a href="{{ route('school.classes.assessments.create', $offering) }}" class="text-indigo-700 hover:underline">New assessment</a>
                    <a href="{{ route('school.classes.results', $offering) }}" class="text-indigo-700 hover:underline">Gradebook and results</a>
                </div>
            </x-panel>
        @endcan

        @can('announce', $offering)
            <x-panel title="Class announcements">
                @forelse ($announcements as $announcement)
                    <p class="text-sm"><a href="{{ route('school.announcements.show', $announcement) }}" class="text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                        <span class="text-slate-500">· {{ $announcement->published_at->diffForHumans() }}</span></p>
                @empty
                    <p class="text-sm text-slate-500">No current announcements for this class.</p>
                @endforelse
                <a href="{{ route('school.announcements.create') }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">New announcement</a>
            </x-panel>
        @endcan
    </div>
</x-layouts.app>
