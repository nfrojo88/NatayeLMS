<x-layouts.app :title="__('Students to follow up')" :subtitle="__('Students whose recent attendance or missed work may need a word with them or their family. Nothing is sent to anyone from this page.')">
    @if ($window === null)
        <x-empty-state icon="calendar" :title="__('No current academic year')">{{ __('The list counts the days of the current academic year.') }}</x-empty-state>
    @else
        <div class="card mb-5 p-4 text-sm text-slate-600">
            <p>
                {{ __('Counted from :from to :to, from submitted registers and published assignments.', ['from' => $window[0]->translatedFormat('M j'), 'to' => $window[1]->translatedFormat('M j, Y')]) }}
                @if (in_array('own', $scope, true))
                    {{ __('Only your own classes are counted.') }}
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-500">
                {{ __('On the list when: absent on :days or more days; attendance below :rate%; late :late or more times; :work or more pieces of work not handed in.', ['days' => config('followup.absent_days'), 'rate' => config('followup.rate_below'), 'late' => config('followup.late'), 'work' => config('followup.missing_work')]) }}
            </p>
        </div>

        <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filter') }}">
            <a href="{{ route('school.follow-up') }}" @class(['btn btn-sm', 'btn-primary' => $reason === null, 'btn-secondary' => $reason !== null])>{{ __('All') }}</a>
            @foreach ($counts as $key => $count)
                @if ($count > 0 || $reason === $key)
                    <a href="{{ route('school.follow-up', ['reason' => $key]) }}" @class(['btn btn-sm', 'btn-primary' => $reason === $key, 'btn-secondary' => $reason !== $key])>
                        {{ \App\Domains\Reporting\FollowUp::reasonLabel($key) }} <span class="tabular-nums">({{ $count }})</span>
                    </a>
                @endif
            @endforeach
        </nav>

        @if ($rows->isEmpty())
            <x-empty-state icon="check-badge" :title="__('Nobody to follow up')">{{ __('No student reaches the limits above.') }}</x-empty-state>
        @else
            <p class="mb-3 text-sm text-slate-600" role="status">{{ trans_choice(':count student to follow up.|:count students to follow up.', $total, ['count' => $total]) }}</p>
            <div class="card overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Student') }}</th>
                            <th class="px-4 py-2">{{ __('Section') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Days absent') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Attendance') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Late') }}</th>
                            <th class="px-4 py-2 text-right">{{ __('Work missing') }}</th>
                            <th class="px-4 py-2">{{ __('Why') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            @php($student = $students->get($row['student_id']))
                            @continue($student === null)
                            <tr>
                                <td class="px-4 py-2">
                                    @if ($canOpen)
                                        <a href="{{ route('school.students.show', $student) }}" class="whitespace-nowrap font-medium text-indigo-700 hover:underline">{{ $student->fullName() }}</a>
                                    @else
                                        <span class="font-medium">{{ $student->fullName() }}</span>
                                    @endif
                                    <span class="block text-xs text-slate-500 tabular-nums">{{ $student->admission_number }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-2">{{ $student->activeEnrollment?->section->label() }}</td>
                                <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-red-700' => in_array('absent', $row['reasons'], true)])>{{ $row['absent_days'] }}</td>
                                <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-red-700' => in_array('rate', $row['reasons'], true)])>{{ $row['rate'] === null ? '—' : $row['rate'].'%' }}</td>
                                <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-amber-700' => in_array('late', $row['reasons'], true)])>{{ $row['late'] }}</td>
                                <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-amber-700' => in_array('work', $row['reasons'], true)])>{{ $scope['work'] === null ? '—' : $row['missing'] }}</td>
                                <td class="px-4 py-2">
                                    <span class="flex flex-wrap gap-1">
                                        @foreach ($row['reasons'] as $r)
                                            <x-badge :color="in_array($r, ['absent', 'rate'], true) ? 'red' : 'amber'">{{ \App\Domains\Reporting\FollowUp::reasonLabel($r) }}</x-badge>
                                        @endforeach
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right">
                                    @if ($canMessage)
                                        <a href="{{ route('messages.create', ['student' => $student->id]) }}" class="whitespace-nowrap text-indigo-700 hover:underline">{{ __('Message parents') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($total > $rows->count())
                <p class="mt-2 text-xs text-slate-500">{{ __('Showing the first :count.', ['count' => $rows->count()]) }}</p>
            @endif
        @endif
    @endif
</x-layouts.app>
