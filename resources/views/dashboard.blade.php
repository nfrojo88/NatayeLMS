<x-layouts.app :title="__('Dashboard')" :heading="false">
    @php
        $hour = (int) $school->local(now(), 'G');
        $firstName = \Illuminate\Support\Str::before(auth()->user()->name, ' ') ?: auth()->user()->name;
    @endphp
    <section class="bg-circuit relative mb-8 overflow-hidden rounded-[var(--radius-card)] px-6 py-7 text-white shadow-[var(--shadow-card)] sm:px-8 sm:py-9">
        <p class="eyebrow eyebrow-light">{{ $school->today()->translatedFormat('l, j F Y') }}</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">
            {{ $hour < 12 ? __('Good morning, :name', ['name' => $firstName]) : ($hour < 18 ? __('Good afternoon, :name', ['name' => $firstName]) : __('Good evening, :name', ['name' => $firstName])) }}
        </h1>
        <p class="mt-2 text-sm text-[#B9C8E6]">{{ $school->name }} · {{ __('Your roles: :roles', ['roles' => $roles->join(', ') ?: __('none')]) }}</p>
        <x-logo-mark tone="white" class="pointer-events-none absolute -right-6 -bottom-10 hidden h-48 w-48 opacity-15 sm:block" />
    </section>

    @if ($school->status->value === 'pending')
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('This school is being set up and is not yet activated by the Nataye team.') }}
        </div>
    @endif

    @if ($openChecks > 0)
        <a href="{{ route('school.data-checks') }}" class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:border-amber-300">
            <x-icon name="bell" class="h-5 w-5 shrink-0" />
            <span class="flex-1">{{ trans_choice(':count check needs attention.|:count checks need attention.', $openChecks, ['count' => $openChecks]) }}</span>
            <span class="font-semibold">{{ __('Data checks') }} →</span>
        </a>
    @endif

    @if ($followUp > 0)
        <a href="{{ route('school.follow-up') }}" class="mb-6 flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 hover:border-red-300">
            <x-icon name="heart" class="h-5 w-5 shrink-0" />
            <span class="flex-1">{{ trans_choice(':count student to follow up: often absent, late or missing work.|:count students to follow up: often absent, late or missing work.', $followUp, ['count' => $followUp]) }}</span>
            <span class="font-semibold">{{ __('Follow up') }} →</span>
        </a>
    @endif

    @if ($setup)
        <section class="mb-8">
            @php
                $setupDone = collect([$setup['profile_complete'], $setup['active_staff'] > 0, $setup['current_year'], $setup['grades'], $setup['subjects'], $setup['sections'], $setup['students']])->filter()->count();
            @endphp
            <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-lg font-semibold">{{ __('School setup') }}</h2>
                <div class="flex items-center gap-3 text-sm text-slate-500">
                    <span>{{ __(':done of :total done', ['done' => $setupDone, 'total' => 7]) }}</span>
                    <span class="h-2 w-32 overflow-hidden rounded-full bg-slate-200"><span class="block h-full rounded-full bg-brand-gradient" style="width: {{ round($setupDone / 7 * 100) }}%"></span></span>
                </div>
            </div>
            <ul class="divide-y divide-slate-200 card">
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>{{ __('Complete the school profile (email, phone, city)') }}</span>
                    @if ($setup['profile_complete'])
                        <span class="text-green-700">{{ __('Done') }}</span>
                    @else
                        <a href="{{ route('school.settings.edit') }}" class="text-indigo-700 hover:underline">{{ __('Open settings') }}</a>
                    @endif
                </li>
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>{{ __('Invite staff') }}</span>
                    <span class="text-slate-600">
                        {{ __(':active active · :invited invited', ['active' => $setup['active_staff'], 'invited' => $setup['invited_staff']]) }}
                        · <a href="{{ route('school.staff.create') }}" class="text-indigo-700 hover:underline">{{ __('Invite') }}</a>
                    </span>
                </li>
                @foreach ([
                    [__('Set a current academic year'), $setup['current_year']?->name, route('school.academics.years.index')],
                    [__('Grades'), $setup['grades'] ? __(':count grades', ['count' => $setup['grades']]) : null, route('school.academics.structure')],
                    [__('Subjects'), $setup['subjects'] ? __(':count subjects', ['count' => $setup['subjects']]) : null, route('school.academics.subjects.index')],
                    [__('Sections'), $setup['sections'] ? __(':count sections', ['count' => $setup['sections']]) : null, route('school.academics.years.index')],
                    [__('Admit or import students'), $setup['students'] ? __(':count active students', ['count' => $setup['students']]) : null, route('school.students.index')],
                ] as [$label, $done, $link])
                    <li class="flex items-center justify-between px-4 py-3 text-sm">
                        <span>{{ $label }}</span>
                        @if ($done)
                            <span class="text-green-700">{{ $done }}</span>
                        @else
                            <a href="{{ $link }}" class="text-indigo-700 hover:underline">{{ __('Set up') }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($staffCheckIn)
        <x-panel :title="__('My attendance today')" class="mb-6">
            @include('school.staff-attendance._check-in', ['today' => $staffCheckIn['today']])
        </x-panel>
    @endif

    @if ($academyPlan)
        <section class="mb-6" aria-label="{{ __('My study plan') }}">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Nataye Academy') }} · {{ __('My study plan') }}</h2>
                <a href="{{ route('academy.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ __('Nataye Academy') }} →</a>
            </div>
            @include('academy._plan', ['plan' => $academyPlan])
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        @if ($teaching)
            <x-panel :title="__('Today · :date', ['date' => $teaching['today']->translatedFormat('l, M j')])">
                @if ($teaching['noClasses'])
                    <p class="mb-3 rounded-xl bg-green-50 px-3 py-2 text-sm text-green-800">{{ __('No classes today: :event.', ['event' => $teaching['noClasses']->title]) }}</p>
                @endif
                @if ($teaching['periods']->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No periods on your timetable today.') }}</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($teaching['periods'] as $period)
                            @php($session = $teaching['sessions']->get($period->class_offering_id))
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span class="font-medium tabular-nums tracking-tight text-xs">{{ substr($period->starts_at, 0, 5) }}–{{ substr($period->ends_at, 0, 5) }}</span>
                                <a href="{{ route('school.classes.show', $period->offering) }}" class="flex-1 text-indigo-700 hover:underline">{{ $period->offering->label() }}</a>
                                @if ($session && ! $session->isDraft())
                                    <x-badge :color="$session->status->color()">{{ __('Attendance: :status', ['status' => $session->status->label()]) }}</x-badge>
                                @else
                                    <a href="{{ route('school.classes.attendance', $period->offering) }}" class="text-indigo-700 hover:underline">{{ __('Take attendance') }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('school.classes.index') }}" class="mt-4 inline-block text-sm text-indigo-700 hover:underline">{{ __('All my classes') }}</a>
            </x-panel>
        @endif

        @if ($teacherLive->isNotEmpty())
            <x-panel :title="__('Live lessons')">
                @include('agenda._live', ['lessons' => $teacherLive, 'join' => true, 'withClass' => true])
            </x-panel>
        @endif

        @if ($todo && ($todo['toGrade']->isNotEmpty() || $todo['toMark']->isNotEmpty() || $todo['registers']->isNotEmpty()))
            <x-panel :title="__('To do')">
                @foreach ($todo['registers']->take(8) as $missing)
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-slate-100 py-2 text-sm first:border-0">
                        <span>{{ $missing['draft'] ? __('Register not submitted') : __('Register missing') }} · {{ $missing['offering']->label() }}</span>
                        <a href="{{ route('school.classes.attendance', [$missing['offering'], 'date' => $missing['date']->toDateString()]) }}" class="text-indigo-700 hover:underline">{{ $missing['date']->translatedFormat('D, M j') }}</a>
                    </div>
                @endforeach
                @if ($todo['registers']->count() > 8)
                    <p class="py-1 text-xs text-slate-500">{{ __('and :count more registers', ['count' => $todo['registers']->count() - 8]) }}</p>
                @endif
                @foreach ($todo['toGrade'] as $row)
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-slate-100 py-2 text-sm first:border-0">
                        <span>{{ $row['assignment']->title }} <span class="text-xs text-slate-500">· {{ $row['assignment']->offering->label() }}</span></span>
                        <a href="{{ route('school.assignments.show', $row['assignment']) }}" class="text-indigo-700 hover:underline">{{ trans_choice('{1} :count to grade|[2,*] :count to grade', $row['count']) }}</a>
                    </div>
                @endforeach
                @foreach ($todo['toMark'] as $row)
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-t border-slate-100 py-2 text-sm first:border-0">
                        <span>{{ $row['assessment']->title }} <span class="text-xs text-slate-500">· {{ $row['assessment']->offering->label() }}</span></span>
                        <a href="{{ route('school.assessments.show', $row['assessment']) }}" class="text-indigo-700 hover:underline">{{ trans_choice('{1} :count quiz to mark|[2,*] :count quizzes to mark', $row['count']) }}</a>
                    </div>
                @endforeach
            </x-panel>
        @endif

        @if ($children !== null)
            <x-panel :title="__('My children')">
                @forelse ($children as $link)
                    <p class="py-1 text-sm"><a href="{{ route('family.show', $link->student) }}" class="font-medium text-indigo-700 hover:underline">{{ $link->student->fullName() }}</a></p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No children are linked to your account yet. Once the school verifies the link, they appear here.') }}</p>
                @endforelse
            </x-panel>
        @endif

        @if ($meetings->isNotEmpty())
            <x-panel :title="__('Parent meetings')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($meetings as $meeting)
                        @php($mine = $meeting->teacher_membership_id === $currentMembership->id)
                        <li class="flex gap-4 py-2">
                            <span class="w-32 shrink-0 tabular-nums text-slate-600">{{ $school->local($meeting->starts_at, 'D M j, H:i') }}</span>
                            <a href="{{ $mine ? route('school.meetings.index') : route('family.meetings', $meeting->student) }}" class="text-indigo-700 hover:underline">
                                {{ $mine ? $meeting->student?->fullName() : __(':teacher about :name', ['teacher' => $meeting->teacher->user?->name, 'name' => $meeting->student?->first_name]) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif

        @if ($agenda)
            <x-panel :title="__('Today')">
                @include('agenda._today', ['today' => $agenda['today']])
                <a href="{{ route('timetable.mine') }}" class="mt-3 inline-block text-sm text-indigo-700 hover:underline">{{ __('My timetable') }}</a>
            </x-panel>
            @if ($agenda['live']->isNotEmpty())
                <x-panel :title="__('Live lessons')">
                    @include('agenda._live', ['lessons' => $agenda['live'], 'join' => true])
                </x-panel>
            @endif
            <x-panel :title="__('Due soon')">
                @include('agenda._due', ['items' => $agenda['due'], 'links' => true])
                <a href="{{ route('learn.assignments.index') }}" class="mt-3 inline-block text-sm text-indigo-700 hover:underline">{{ __('All my work') }}</a>
            </x-panel>
            <x-panel :title="__('Coming tests and exams')">
                @include('agenda._tests', ['tests' => $agenda['tests'], 'school' => $currentSchool])
            </x-panel>
        @endif

        @if ($learning !== null)
            <x-panel :title="__('My courses')">
                @forelse ($learning as $item)
                    <div class="mb-4">
                        <a href="{{ route('learn.courses.show', $item['course']) }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ $item['course']->title }}</a>
                        @include('learn._progress', ['percent' => $item['percent']])
                        <p class="mt-1 text-xs text-slate-500">{{ __(':done of :total lessons', ['done' => $item['completed'], 'total' => $item['total']]) }}
                            @if ($item['next']) · <a href="{{ route('learn.lessons.show', $item['next']) }}" class="text-indigo-700 hover:underline">{{ __('continue') }}</a> @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No courses have been published for your classes yet.') }}</p>
                @endforelse
            </x-panel>
        @endif

        @if ($awaitingApproval || $notesWaiting)
            <x-panel :title="__('Attendance')">
                @if ($awaitingApproval)
                    <a href="{{ route('school.attendance.index', ['status' => 'submitted']) }}" class="block text-sm text-indigo-700 hover:underline">
                        {{ trans_choice('{1} :count register awaiting approval|[2,*] :count registers awaiting approval', $awaitingApproval) }}
                    </a>
                @endif
                @if ($notesWaiting)
                    <a href="{{ route('school.absence-notes.index') }}" class="block text-sm text-indigo-700 hover:underline">
                        {{ trans_choice('{1} :count absence note waiting for an answer|[2,*] :count absence notes waiting for an answer', $notesWaiting) }}
                    </a>
                @endif
            </x-panel>
        @endif

        <x-panel :title="__('Coming up')">
            @forelse ($upcoming as $event)
                <div class="mb-2 flex flex-wrap items-baseline gap-2 text-sm">
                    <span class="w-40 shrink-0 text-xs text-slate-500">{{ $event->dateLabel() }}</span>
                    <span class="font-medium">{{ $event->title }}</span>
                    <x-badge :color="$event->category->color()">{{ $event->category->label() }}</x-badge>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('Nothing on the calendar in the next 30 days.') }}</p>
            @endforelse
            <a href="{{ route('school.calendar.index') }}" class="mt-2 inline-block text-sm text-indigo-700 hover:underline">{{ __('Open the calendar') }}</a>
        </x-panel>

        <x-panel :title="__('Announcements')">
            @forelse ($announcements as $announcement)
                <div class="mb-3">
                    <a href="{{ route('school.announcements.show', $announcement) }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                    <p class="text-xs text-slate-500">{{ $announcement->published_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No current announcements.') }}</p>
            @endforelse
            <a href="{{ route('school.announcements.index') }}" class="mt-2 inline-block text-sm text-indigo-700 hover:underline">{{ __('All announcements') }}</a>
        </x-panel>
    </div>
</x-layouts.app>
