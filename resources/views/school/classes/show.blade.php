<x-layouts.app :title="$offering->label()">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('school.classes.index') }}" class="text-indigo-700 hover:underline">← {{ __('Classes') }}</a>
        <span>{{ $offering->academicYear->name }}</span>
        <span>{{ __('Teacher:') }} {{ $offering->teacher?->user->name ?? __('not assigned') }}</span>
        <span>{{ trans_choice(':count student|:count students', $rosterCount) }}</span>
        @can('timetable.view')
            <a href="{{ route('school.timetable.show', $offering->section) }}" class="text-indigo-700 hover:underline">{{ __('Timetable') }}</a>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @can('viewAttendance', $offering)
            <x-panel :title="__('Attendance')">
                @can('recordAttendance', $offering)
                    <form method="GET" action="{{ route('school.classes.attendance', $offering) }}" class="mb-4 flex flex-wrap items-end gap-3">
                        <x-field :label="__('Date')" name="date" type="date" :value="$today->toDateString()" :max="$today->toDateString()" />
                        <x-button>{{ __('Take attendance') }}</x-button>
                    </form>
                @endcan

                @if ($sessions->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No attendance recorded yet.') }}</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($sessions as $session)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ $session->isDraft() ? route('school.classes.attendance', [$offering, 'date' => $session->attendance_date->toDateString()]) : route('school.attendance.show', $session) }}"
                                   class="text-indigo-700 hover:underline">{{ $session->attendance_date->translatedFormat('D, M j') }}</a>
                                <span class="text-slate-500">{{ __(':count absent', ['count' => $session->absent_count]) }}</span>
                                <x-badge :color="$session->status->color()">{{ $session->status->label() }}</x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        @endcan

        @can('teach', $offering)
            <x-panel :title="__('Course')">
                @if ($offering->courseSection)
                    @php($course = $offering->courseSection->course)
                    <p class="text-sm">
                        <a href="{{ route('school.courses.show', $course) }}" class="font-medium text-indigo-700 hover:underline">{{ $course->title }}</a>
                        <x-badge :color="$course->status->color()" class="ml-2">{{ $course->status->label() }}</x-badge>
                    </p>
                @else
                    <p class="mb-4 text-sm text-slate-600">{{ __('This class has no course yet. Create one to publish lessons for its students.') }}</p>
                    <form method="POST" action="{{ route('school.classes.course.store', $offering) }}" class="space-y-4">
                        @csrf
                        @if ($sharedCourses->isNotEmpty())
                            <x-select :label="__('Course')" name="course_id" :placeholder="__('Create a new course')">
                                @foreach ($sharedCourses as $course)
                                    <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ __('Use “:title” (shared)', ['title' => $course->title]) }}</option>
                                @endforeach
                            </x-select>
                        @endif
                        <x-field :label="__('New course title')" name="title" :placeholder="$offering->subject->name.' · '.$offering->section->grade->name" />
                        <x-button>{{ __('Set up course') }}</x-button>
                    </form>
                @endif
            </x-panel>
        @endcan

        @can('manageAssignments', $offering)
            <x-panel :title="__('Assignments')">
                @forelse ($assignments as $assignment)
                    <p class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <a href="{{ route('school.assignments.show', $assignment) }}" class="text-indigo-700 hover:underline">{{ $assignment->title }}</a>
                        <span class="flex items-center gap-2 text-slate-500">{{ $assignment->submissions_count }} {{ Str::plural('submission', $assignment->submissions_count) }}
                            <x-badge :color="$assignment->status->color()">{{ $assignment->status->label() }}</x-badge></span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No assignments yet.') }}</p>
                @endforelse
                <a href="{{ route('school.classes.assignments.create', $offering) }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">{{ __('New assignment') }}</a>
            </x-panel>
        @endcan

        @can('manageAssessments', $offering)
            <x-panel :title="__('Tests and quizzes')">
                @forelse ($assessments as $assessment)
                    <p class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <a href="{{ route('school.assessments.show', $assessment) }}" class="text-indigo-700 hover:underline">{{ $assessment->title }}</a>
                        <span class="flex items-center gap-2 text-slate-500">{{ $assessment->term->name }} · {{ $assessment->delivery->label() }}
                            <x-badge :color="$assessment->status->color()">{{ $assessment->status->label() }}</x-badge></span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No assessments yet.') }}</p>
                @endforelse
                <div class="mt-4 flex gap-4 text-sm">
                    <a href="{{ route('school.classes.assessments.create', $offering) }}" class="text-indigo-700 hover:underline">{{ __('New assessment') }}</a>
                    <a href="{{ route('school.classes.results', $offering) }}" class="text-indigo-700 hover:underline">{{ __('Gradebook and results') }}</a>
                </div>
            </x-panel>
        @endcan

        @can('announce', $offering)
            <x-panel :title="__('Class announcements')">
                @forelse ($announcements as $announcement)
                    <p class="text-sm"><a href="{{ route('school.announcements.show', $announcement) }}" class="text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                        <span class="text-slate-500">· {{ $announcement->published_at->diffForHumans() }}</span></p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No current announcements for this class.') }}</p>
                @endforelse
                <a href="{{ route('school.announcements.create') }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">{{ __('New announcement') }}</a>
            </x-panel>
        @endcan
    </div>
</x-layouts.app>
