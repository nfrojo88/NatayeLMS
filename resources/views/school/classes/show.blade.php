<x-layouts.app :title="$offering->label()">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('school.classes.index') }}" class="text-indigo-700 hover:underline">← {{ __('Classes') }}</a>
        <span>{{ $offering->academicYear->name }}</span>
        <span>{{ __('Teacher:') }} {{ $offering->teacher?->user->name ?? __('not assigned') }}</span>
        <span>{{ trans_choice(':count student|:count students', $rosterCount) }}</span>
        @if (app(\App\Domains\People\Behaviour::class)->canRecordFor($offering))
            <a href="{{ route('school.classes.behaviour', $offering) }}" class="text-indigo-700 hover:underline">{{ __('Behaviour notes') }}</a>
        @endif
        @can('timetable.view')
            <a href="{{ route('school.timetable.show', $offering->section) }}" class="text-indigo-700 hover:underline">{{ __('Timetable') }}</a>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @can('viewAttendance', $offering)
            <x-panel :title="__('Attendance')">
                <x-slot:actions>
                    <a href="{{ route('school.classes.print.register', $offering) }}" class="btn btn-secondary btn-sm">{{ __('Print a paper register') }}</a>
                </x-slot:actions>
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
                    <p class="mt-2 text-sm"><a href="{{ route('school.classes.progress', $offering) }}" class="text-indigo-700 hover:underline">{{ __('Student progress') }} →</a></p>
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

        <x-panel :title="__('Class diary')">
            @if ($diary->isEmpty())
                <p class="text-sm text-slate-500">{{ __('No diary entries yet.') }}</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($diary as $entry)
                        <li class="py-2"><span class="tabular-nums text-xs text-slate-500">{{ $entry->entry_date->translatedFormat('D M j') }}</span> · {{ $entry->topic }}</li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('school.classes.diary', $offering) }}" class="mt-3 inline-block text-sm font-medium text-indigo-700 hover:underline">
                @can('teach', $offering) {{ __('Write in the diary') }} @else {{ __('Open the diary') }} @endcan →
            </a>
        </x-panel>

        @can('teach', $offering)
            <x-panel :title="__('Live lessons')">
                @error('lesson') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror
                @forelse ($liveLessons as $lesson)
                    <div class="border-t border-slate-100 py-2 text-sm first:border-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium tabular-nums tracking-tight text-xs">{{ $currentSchool->local($lesson->starts_at, 'D M j, H:i') }}</span>
                            <span class="font-medium">{{ $lesson->title }}</span>
                            <span class="text-xs text-slate-500">{{ $lesson->mode->label() }} · {{ trans_choice('{1} :count minute|[2,*] :count minutes', $lesson->minutes()) }}</span>
                            @if ($lesson->isCancelled())
                                <x-badge color="red">{{ __('Cancelled') }}</x-badge>
                            @elseif ($lesson->ends_at->isPast())
                                <x-badge>{{ __('Ended') }}</x-badge>
                            @endif
                        </div>
                        @if (! $lesson->isCancelled() && ! $lesson->ends_at->isPast())
                            <form method="POST" action="{{ route('school.live-lessons.cancel', $lesson) }}" class="mt-1 flex flex-wrap gap-2" data-confirm="{{ __('Cancel this live lesson? The class will be told.') }}">
                                @csrf
                                <input type="text" name="cancel_reason" maxlength="255" placeholder="{{ __('Reason (optional)') }}" class="input px-2 py-1 text-xs">
                                <button class="text-xs text-red-700 hover:underline">{{ __('Cancel lesson') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No live lessons scheduled.') }}</p>
                @endforelse

                <form method="POST" action="{{ route('school.classes.live-lessons.store', $offering) }}" class="mt-4 space-y-3 border-t border-slate-200 pt-4">
                    @csrf
                    <h3 class="text-sm font-medium">{{ __('Schedule a live lesson') }}</h3>
                    <x-field :label="__('Title')" name="title" maxlength="150" required />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-field :label="__('Starts')" name="starts_at" type="datetime-local" required />
                        <x-field :label="__('Minutes')" name="minutes" type="number" min="10" max="240" :value="40" required />
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm">
                        @foreach (\App\Domains\Learning\Enums\LiveLessonMode::cases() as $mode)
                            <label class="inline-flex items-center gap-1"><input type="radio" name="mode" value="{{ $mode->value }}" @checked(old('mode', 'online') === $mode->value)> {{ $mode->label() }}</label>
                        @endforeach
                    </div>
                    <x-field :label="__('Meeting link (for online lessons)')" name="meeting_url" type="url" maxlength="500" placeholder="https://" />
                    <x-field :label="__('Room or place')" name="location" maxlength="100" />
                    <x-field :label="__('Note for students')" name="notes" maxlength="1000" />
                    <p class="text-xs text-slate-500">{{ __('Students see the meeting link from :minutes minutes before the start. Times are in the school\'s time zone.', ['minutes' => \App\Domains\Learning\Models\LiveLesson::JOIN_EARLY_MINUTES]) }}</p>
                    <x-button>{{ __('Schedule and tell the class') }}</x-button>
                </form>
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
