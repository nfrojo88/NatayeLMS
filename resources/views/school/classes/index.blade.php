<x-layouts.app :title="$seeAll ? __('Classes') : __('My classes')">
    @if ($year === null)
        <x-empty-state :title="__('No current academic year')">
            {{ __('Classes appear once a current academic year is set.') }}
        </x-empty-state>
    @elseif ($offerings->isEmpty())
        <x-empty-state :title="__('No classes yet')">
            @if ($seeAll)
                {{ __('Add subjects to sections under Academics to create classes.') }}
            @else
                {{ __('You have no classes assigned in :year. Ask the school administrator to assign you as a subject teacher.', ['year' => $year->name]) }}
            @endif
        </x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-600">{{ $year->name }} · {{ __('today is :date', ['date' => $today->translatedFormat('l, M j')]) }}</p>
        <x-table :headers="[__('Class'), __('Teacher'), __('Course'), __('Attendance today'), '']">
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
                            <span class="text-slate-400">{{ __('Not taken') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        @can('recordAttendance', $offering)
                            @if (! $session || $session->isDraft())
                                <a href="{{ route('school.classes.attendance', $offering) }}" class="text-indigo-700 hover:underline">{{ __('Take attendance') }}</a>
                            @endif
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-layouts.app>
