<x-layouts.app :title="__('My homeroom')" :subtitle="__('Your section at a glance: today\'s marks and the last 30 days in every subject, not only the ones you teach.')">
    @foreach ($views as $view)
        @php($section = $view['section'])
        <section class="mb-8" aria-labelledby="homeroom-{{ $section->id }}">
            <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                <h2 id="homeroom-{{ $section->id }}" class="text-lg font-semibold">{{ $section->label() }}</h2>
                <span class="text-sm text-slate-500">{{ trans_choice(':count student|:count students', $view['students']->count(), ['count' => $view['students']->count()]) }}</span>
                <a href="{{ route('school.academics.sections.show', $section) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Section') }}</a>
                <a href="{{ route('school.timetable.show', $section) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Timetable') }}</a>
                <a href="{{ route('school.academics.sections.print', $section) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Print class list') }}</a>
                <a href="{{ route('school.academics.sections.tests', $section) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Test schedule') }}</a>
                <a href="{{ route('school.report-comments.edit', $section) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Report card comments') }}</a>
            </div>

            @if ($view['students']->isEmpty())
                <x-empty-state icon="users" :title="__('No students in this section yet')" />
            @else
                <div class="card overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th class="px-4 py-2">{{ __('Student') }}</th>
                                <th class="px-4 py-2">{{ __('Today') }}</th>
                                <th class="px-4 py-2 text-right">{{ __('Days absent') }}</th>
                                <th class="px-4 py-2 text-right">{{ __('Attendance') }}</th>
                                <th class="px-4 py-2 text-right">{{ __('Late') }}</th>
                                <th class="px-4 py-2 text-right">{{ __('Work missing') }}</th>
                                <th class="px-4 py-2">{{ __('Parents') }}</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($view['students'] as $student)
                                @php($f = $view['figures'][$student->id])
                                @php($marks = $view['today']->get($student->id))
                                <tr @class(['bg-red-50/40' => $f['reasons'] !== []])>
                                    <td class="whitespace-nowrap px-4 py-2">
                                        <a href="{{ route('school.students.progress', $student) }}" class="font-medium text-indigo-700 hover:underline">{{ $student->fullName() }}</a>
                                        <span class="block text-xs text-slate-500 tabular-nums">{{ $student->admission_number }}</span>
                                    </td>
                                    <td class="px-4 py-2">
                                        @if ($marks === null)
                                            <span class="text-slate-400">—</span>
                                        @elseif (($marks['absent'] ?? 0) > 0)
                                            <x-badge color="red">{{ trans_choice('Absent in :count class|Absent in :count classes', $marks['absent'], ['count' => $marks['absent']]) }}</x-badge>
                                        @elseif (($marks['late'] ?? 0) > 0)
                                            <x-badge color="amber">{{ __('Late') }}</x-badge>
                                        @elseif (($marks['excused'] ?? 0) > 0)
                                            <x-badge color="indigo">{{ __('Excused') }}</x-badge>
                                        @else
                                            <x-badge color="green">{{ __('Present') }}</x-badge>
                                        @endif
                                    </td>
                                    <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-red-700' => in_array('absent', $f['reasons'], true)])>{{ $f['absent_days'] }}</td>
                                    <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-red-700' => in_array('rate', $f['reasons'], true)])>{{ $f['rate'] === null ? '—' : $f['rate'].'%' }}</td>
                                    <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-amber-700' => in_array('late', $f['reasons'], true)])>{{ $f['late'] }}</td>
                                    <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-amber-700' => in_array('work', $f['reasons'], true)])>{{ $f['missing'] }}</td>
                                    <td class="px-4 py-2">
                                        @if (($view['guardians'][$student->id] ?? 0) > 0)
                                            <span class="text-slate-600">{{ trans_choice(':count verified|:count verified', $view['guardians'][$student->id], ['count' => $view['guardians'][$student->id]]) }}</span>
                                        @else
                                            <x-badge color="amber">{{ __('None verified') }}</x-badge>
                                        @endif
                                    </td>
                                    <td class="space-x-3 whitespace-nowrap px-4 py-2 text-right">
                                        <a href="{{ route('school.students.behaviour', $student) }}" class="text-indigo-700 hover:underline">{{ __('Behaviour') }}</a>
                                        <a href="{{ route('school.students.health', $student) }}" class="text-indigo-700 hover:underline">{{ __('Health') }}</a>
                                        <a href="{{ route('school.students.pickup', $student) }}" class="text-indigo-700 hover:underline">{{ __('Pickup') }}</a>
                                        @if ($canMessage && ($view['guardians'][$student->id] ?? 0) > 0)
                                            <a href="{{ route('messages.create', ['student' => $student->id]) }}" class="whitespace-nowrap text-indigo-700 hover:underline">{{ __('Message parents') }}</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach

    @if ($window)
        <p class="text-xs text-slate-500">{{ __('Counted from :from to :to, from submitted registers and published assignments.', ['from' => $window[0]->translatedFormat('M j'), 'to' => $window[1]->translatedFormat('M j, Y')]) }}</p>
    @endif
</x-layouts.app>
