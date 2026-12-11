<x-layouts.app title="Dashboard">
    <div class="mb-6">
        <p class="text-slate-600">{{ $school->name }}</p>
        <p class="text-sm text-slate-500">Your roles: {{ $roles->join(', ') ?: 'none' }}</p>
    </div>

    @if ($school->status->value === 'pending')
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This school is being set up and is not yet activated by the Nataye team.
        </div>
    @endif

    @if ($setup)
        <section class="mb-8">
            <h2 class="mb-3 text-lg font-semibold">School setup</h2>
            <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>Complete the school profile (email, phone, city)</span>
                    @if ($setup['profile_complete'])
                        <span class="text-green-700">Done</span>
                    @else
                        <a href="{{ route('school.settings.edit') }}" class="text-indigo-700 hover:underline">Open settings</a>
                    @endif
                </li>
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>Invite staff</span>
                    <span class="text-slate-600">
                        {{ $setup['active_staff'] }} active · {{ $setup['invited_staff'] }} invited
                        · <a href="{{ route('school.staff.create') }}" class="text-indigo-700 hover:underline">Invite</a>
                    </span>
                </li>
                @foreach ([
                    ['Set a current academic year', $setup['current_year']?->name, route('school.academics.years.index')],
                    ['Grades', $setup['grades'] ? $setup['grades'].' grades' : null, route('school.academics.structure')],
                    ['Subjects', $setup['subjects'] ? $setup['subjects'].' subjects' : null, route('school.academics.subjects.index')],
                    ['Sections', $setup['sections'] ? $setup['sections'].' sections' : null, route('school.academics.years.index')],
                    ['Admit or import students', $setup['students'] ? $setup['students'].' active students' : null, route('school.students.index')],
                ] as [$label, $done, $link])
                    <li class="flex items-center justify-between px-4 py-3 text-sm">
                        <span>{{ $label }}</span>
                        @if ($done)
                            <span class="text-green-700">{{ $done }}</span>
                        @else
                            <a href="{{ $link }}" class="text-indigo-700 hover:underline">Set up</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($teaching)
            <x-panel :title="'Today · '.$teaching['today']->format('l, M j')">
                @if ($teaching['periods']->isEmpty())
                    <p class="text-sm text-slate-500">No periods on your timetable today.</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($teaching['periods'] as $period)
                            @php($session = $teaching['sessions']->get($period->class_offering_id))
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span class="font-mono text-xs">{{ substr($period->starts_at, 0, 5) }}–{{ substr($period->ends_at, 0, 5) }}</span>
                                <a href="{{ route('school.classes.show', $period->offering) }}" class="flex-1 text-indigo-700 hover:underline">{{ $period->offering->label() }}</a>
                                @if ($session && ! $session->isDraft())
                                    <x-badge :color="$session->status->color()">Attendance {{ strtolower($session->status->label()) }}</x-badge>
                                @else
                                    <a href="{{ route('school.classes.attendance', $period->offering) }}" class="text-indigo-700 hover:underline">Take attendance</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('school.classes.index') }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">All my classes</a>
            </x-panel>
        @endif

        @if ($children !== null)
            <x-panel title="My children">
                @forelse ($children as $link)
                    <p class="py-1 text-sm"><a href="{{ route('family.show', $link->student) }}" class="font-medium text-indigo-700 hover:underline">{{ $link->student->fullName() }}</a></p>
                @empty
                    <p class="text-sm text-slate-500">No children are linked to your account yet. Once the school verifies the link, they appear here.</p>
                @endforelse
            </x-panel>
        @endif

        @if ($learning !== null)
            <x-panel title="My courses">
                @forelse ($learning as $item)
                    <div class="mb-4">
                        <a href="{{ route('learn.courses.show', $item['course']) }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ $item['course']->title }}</a>
                        @include('learn._progress', ['percent' => $item['percent']])
                        <p class="mt-1 text-xs text-slate-500">{{ $item['completed'] }} of {{ $item['total'] }} lessons
                            @if ($item['next']) · <a href="{{ route('learn.lessons.show', $item['next']) }}" class="text-indigo-700 hover:underline">continue</a> @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No courses have been published for your classes yet.</p>
                @endforelse
            </x-panel>
        @endif

        @if ($awaitingApproval)
            <x-panel title="Attendance">
                <a href="{{ route('school.attendance.index', ['status' => 'submitted']) }}" class="text-sm text-indigo-700 hover:underline">
                    {{ $awaitingApproval }} {{ Str::plural('register', $awaitingApproval) }} awaiting approval
                </a>
            </x-panel>
        @endif

        <x-panel title="Announcements">
            @forelse ($announcements as $announcement)
                <div class="mb-3">
                    <a href="{{ route('school.announcements.show', $announcement) }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                    <p class="text-xs text-slate-500">{{ $announcement->published_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">No current announcements.</p>
            @endforelse
            <a href="{{ route('school.announcements.index') }}" class="mt-2 inline-block text-sm text-indigo-700 hover:underline">All announcements</a>
        </x-panel>
    </div>
</x-layouts.app>
