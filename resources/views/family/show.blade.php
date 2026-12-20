@php use App\Http\Controllers\School\Assessment\ReportCardController; @endphp
<x-layouts.app :title="$student->fullName()">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        @if ($children->count() > 1)
            <nav aria-label="{{ __('Children') }}" class="flex flex-wrap gap-2">
                @foreach ($children as $child)
                    <a href="{{ route('family.show', $child->student) }}"
                       class="rounded-full px-3 py-1 {{ $child->student_id === $student->id ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-surface hover:bg-slate-50' }}">{{ $child->student->first_name }}</a>
                @endforeach
            </nav>
        @endif
        @include('school.students._photo', ['student' => $student, 'size' => 'h-14 w-14'])
        <span>{{ $enrollment ? $enrollment->section->label().' · '.$enrollment->academicYear->name : __('Not currently enrolled') }}</span>
        <span>{{ __('Admission no. :number', ['number' => $student->admission_number]) }}</span>
        @if ($enrollment?->section->homeroomTeacher?->user)
            <span>{{ __('Homeroom teacher: :name', ['name' => $enrollment->section->homeroomTeacher->user->name]) }}</span>
        @endif
        <a href="{{ route('family.week', $student) }}" class="text-indigo-700 hover:underline">{{ __('This week') }}</a>
        <a href="{{ route('family.timetable', $student) }}" class="text-indigo-700 hover:underline">{{ __('Timetable') }}</a>
        <a href="{{ route('family.absences.index', $student) }}" class="text-indigo-700 hover:underline">{{ __('Report an absence') }}</a>
        <a href="{{ route('family.meetings', $student) }}" class="text-indigo-700 hover:underline">{{ __('Book a meeting') }}</a>
        <a href="{{ route('family.behaviour', $student) }}" class="text-indigo-700 hover:underline">{{ __('Notes from teachers') }}</a>
        <a href="{{ route('family.health', $student) }}" class="text-indigo-700 hover:underline">{{ __('Health information') }}</a>
        <a href="{{ route('family.library', $student) }}" class="text-indigo-700 hover:underline">{{ __('Library books') }}</a>
        <a href="{{ route('family.clubs', $student) }}" class="text-indigo-700 hover:underline">{{ __('Clubs') }}</a>
        <a href="{{ route('family.transport', $student) }}" class="text-indigo-700 hover:underline">{{ __('School bus') }}</a>
        <a href="{{ route('family.fees', $student) }}" class="text-indigo-700 hover:underline">{{ __('School fees') }}</a>
        @php($feesOverdue = app(\App\Domains\Fees\Fees::class)->account($student)['overdue'])
        @if ($feesOverdue > 0)
            <a href="{{ route('family.fees', $student) }}"><x-badge color="red">{{ __('Fees overdue: :amount', ['amount' => \App\Domains\Fees\Fees::money($feesOverdue)]) }}</x-badge></a>
        @endif
        @php($slipsWaiting = app(\App\Domains\Communication\PermissionSlips::class)->forStudent($student)->filter(fn ($c) => $c->isOpen($school->today()) && $c->responses->isEmpty())->count())
        <a href="{{ route('family.consent', $student) }}" class="text-indigo-700 hover:underline">{{ __('Permission slips') }}</a>
        <a href="{{ route('family.pickup', $student) }}" class="text-indigo-700 hover:underline">{{ __('Who may collect :name', ['name' => $student->first_name]) }}</a>
        @if ($slipsWaiting > 0)
            <a href="{{ route('family.consent', $student) }}"><x-badge color="amber">{{ trans_choice('{1} :count waiting for your answer|[2,*] :count waiting for your answer', $slipsWaiting) }}</x-badge></a>
        @endif
        @if ($link->can_view_academic)
            <a href="{{ route('family.diary', $student) }}" class="text-indigo-700 hover:underline">{{ __('Class diary') }}</a>
        @endif
        @if ($showMessages ?? false)
            <a href="{{ route('messages.create', ['student' => $student->id]) }}" class="text-indigo-700 hover:underline">{{ __('Message a teacher') }}</a>
        @endif
    </div>

    @if ($link->can_view_academic)
        <a href="{{ route('family.progress', $student) }}" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-[var(--radius-card)] border border-indigo-200 bg-indigo-50 px-5 py-4 hover:bg-indigo-100">
            <span>
                <span class="block font-semibold text-indigo-900">{{ __(':name\'s progress report', ['name' => $student->first_name]) }}</span>
                <span class="text-sm text-indigo-800">{{ __('Marks by subject compared with the class, attendance, homework, online lessons and what to do next.') }}</span>
            </span>
            <span class="text-sm font-medium text-indigo-700">{{ __('Open report') }} →</span>
        </a>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Today')">
            @include('agenda._today', ['today' => $today])
            @if ($live->isNotEmpty())
                <h3 class="mb-1 mt-4 text-sm font-medium">{{ __('Live lessons') }}</h3>
                @include('agenda._live', ['lessons' => $live, 'join' => false])
            @endif
        </x-panel>

        @if ($due !== null)
            <x-panel :title="__('Due soon')">
                @include('agenda._due', ['items' => $due, 'links' => false])
            </x-panel>
        @endif

        @if ($tests !== null)
            <x-panel :title="__('Coming tests and exams')">
                @include('agenda._tests', ['tests' => $tests, 'school' => $school])
            </x-panel>
        @endif

        <x-panel :title="__('Attendance this year')">
            <p class="mb-3 text-sm"><a href="{{ route('family.absences.index', $student) }}" class="text-indigo-700 hover:underline">{{ __('Will :name be away? Tell the school.', ['name' => $student->first_name]) }}</a></p>
            @if ($attendance['total'] === 0)
                <p class="text-sm text-slate-500">{{ __('No attendance recorded yet.') }}</p>
            @else
                <p class="mb-3 text-3xl font-semibold tabular-nums">{{ $attendance['rate'] }}%<span class="ml-2 text-sm font-normal text-slate-500">{{ trans_choice('{1} present or late, of :count class|[2,*] present or late, of :count classes', $attendance['total']) }}</span></p>
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach (\App\Domains\Attendance\Enums\AttendanceStatus::cases() as $status)
                        <x-badge :color="$status->color()">{{ $status->label() }}: {{ $attendance['counts'][$status->value] ?? 0 }}</x-badge>
                    @endforeach
                </div>
                @if ($attendance['recent']->isNotEmpty())
                    <h3 class="mb-1 text-sm font-medium">{{ __('Recent absences and late arrivals') }}</h3>
                    <ul class="text-sm text-slate-600">
                        @foreach ($attendance['recent'] as $record)
                            <li>{{ $record->session->attendance_date->translatedFormat('D, M j') }} · {{ $record->session->offering->subject->name }} · {{ $record->status->label() }}@if ($record->remarks) — {{ $record->remarks }}@endif</li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </x-panel>

        <x-panel :title="__('Announcements')">
            @forelse ($announcements as $announcement)
                <p class="border-b border-slate-100 py-2 text-sm last:border-0">
                    <a href="{{ route('school.announcements.show', $announcement) }}" class="text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                    <span class="text-slate-500">· {{ $announcement->published_at->diffForHumans() }}</span>
                </p>
            @empty
                <p class="text-sm text-slate-500">{{ __('No current announcements.') }}</p>
            @endforelse
        </x-panel>

        @if ($link->can_view_academic)
            <x-panel :title="__('Results')" class="lg:col-span-2">
                @if ($reportCards->isNotEmpty())
                    <p class="mb-3 text-sm">
                        @foreach ($reportCards as $card)
                            <a href="{{ ReportCardController::url($card) }}" class="mr-4 text-indigo-700 hover:underline">{{ __(':term report card (PDF)', ['term' => $card->term->name]) }}</a>
                        @endforeach
                    </p>
                @endif
                @forelse ($results as $termResults)
                    <h3 class="mb-2 mt-2 text-sm font-semibold">{{ $termResults->first()->term->name }}</h3>
                    <x-table :headers="[__('Subject'), __('Score'), __('Grade'), __('Remark')]">
                        @foreach ($termResults as $result)
                            <tr>
                                <td class="px-4 py-2">{{ $result->offering->subject->name }}</td>
                                <td class="px-4 py-2 tabular-nums">{{ number_format((float) $result->percentage, 1) }} %</td>
                                <td class="px-4 py-2">{{ $result->grade_label ?? '—' }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $result->teacher_remark }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No term results have been published yet.') }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Assignments')">
                @forelse ($assignments as $assignment)
                    @php($latest = $assignment->submissions->sortByDesc('attempt_number')->first())
                    <p class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <span>{{ $assignment->title }} <span class="text-slate-500">· {{ $assignment->offering->subject->name }}@if ($assignment->due_at) · {{ __('due :date', ['date' => $school->local($assignment->due_at, 'M j')]) }}@endif</span></span>
                        @if ($latest?->grade?->isReleased())
                            <x-badge color="green">{{ (float) $latest->grade->score }} / {{ (float) $assignment->max_score }}</x-badge>
                        @elseif ($latest)
                            <x-badge color="indigo">{{ $latest->is_late ? __('Submitted late') : __('Submitted') }}</x-badge>
                        @elseif ($assignment->isPastDue())
                            <x-badge color="red">{{ __('Missing') }}</x-badge>
                        @else
                            <x-badge color="amber">{{ __('To do') }}</x-badge>
                        @endif
                    </p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No assignments yet.') }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Online lessons')">
                @forelse ($courses as $row)
                    <div class="border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-medium">{{ $row['course']->title }}</span>
                            <span class="shrink-0 tabular-nums text-slate-600">{{ __(':done of :total lessons', ['done' => $row['completed'], 'total' => $row['total']]) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $row['percent'] }}" aria-label="{{ $row['course']->title }}">
                            <div class="h-full rounded-full bg-brand-gradient" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                        @if ($row['next'])
                            <p class="mt-1 text-xs text-slate-500">{{ __('Next: :lesson', ['lesson' => $row['next']->title]) }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __(':name has no online courses yet.', ['name' => $student->first_name]) }}</p>
                @endforelse
            </x-panel>

            <x-panel :title="__('Test and quiz marks')">
                @forelse ($marks as $mark)
                    <p class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                        <span>{{ $mark->assessment->title }} <span class="text-slate-500">· {{ $mark->assessment->offering->subject->name }}</span></span>
                        <span class="tabular-nums">{{ $mark->is_absent ? __('Absent') : (float) $mark->score.' / '.(float) $mark->assessment->max_score }}</span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No marks released yet.') }}</p>
                @endforelse
            </x-panel>
        @else
            <x-panel class="lg:col-span-2">
                <p class="text-sm text-slate-600">{{ __('The school has not shared grades and coursework for :name with this account. Please contact the school office if you think this is a mistake.', ['name' => $student->first_name]) }}</p>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
