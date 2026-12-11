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

    <x-empty-state title="Nothing here yet">
        Lessons, attendance and results will appear here as they are added in later phases.
    </x-empty-state>
</x-layouts.app>
