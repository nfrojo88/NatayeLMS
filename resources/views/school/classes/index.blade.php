<x-layouts.app :title="$seeAll ? 'Classes' : 'My classes'">
    @if ($year === null)
        <x-empty-state title="No current academic year">
            Classes appear once a current academic year is set.
        </x-empty-state>
    @elseif ($offerings->isEmpty())
        <x-empty-state title="No classes yet">
            @if ($seeAll)
                Add subjects to sections under Academics to create classes.
            @else
                You have no classes assigned in {{ $year->name }}. Ask the school administrator to assign you as a subject teacher.
            @endif
        </x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-600">{{ $year->name }} · today is {{ $today->format('l, M j') }}</p>
        <x-table :headers="['Class', 'Teacher', 'Course', 'Attendance today', '']">
            @foreach ($offerings as $offering)
                @php($session = $todaySessions->get($offering->id))
                <tr>
                    <td class="px-4 py-2">
                        <a href="{{ route('school.classes.show', $offering) }}" class="font-medium text-indigo-700 hover:underline">{{ $offering->subject->name }}</a>
                        <span class="text-slate-500">· {{ $offering->section->label() }}</span>
                    </td>
                    <td class="px-4 py-2 text-slate-600">{{ $offering->teacher?->user->name ?? '—' }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $offering->courseSection?->course->title ?? '—' }}</td>
                    <td class="px-4 py-2">
                        @if ($session)
                            <x-badge :color="$session->status->color()">{{ $session->status->label() }}</x-badge>
                        @else
                            <span class="text-slate-400">Not taken</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        @can('recordAttendance', $offering)
                            @if (! $session || $session->isDraft())
                                <a href="{{ route('school.classes.attendance', $offering) }}" class="text-indigo-700 hover:underline">Take attendance</a>
                            @endif
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-layouts.app>
