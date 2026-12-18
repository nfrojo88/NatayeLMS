<x-layouts.print
    :title="__('Test schedule') . ' · ' . $section->label()"
    :subtitle="$section->academicYear->name . ' · ' . $from->translatedFormat('M j') . ' – ' . $to->translatedFormat('M j, Y')"
    :back="route('school.academics.sections.show', $section)">
    <x-slot:toolbar>
        <form method="GET" class="flex items-center gap-2 text-sm">
            <label class="flex items-center gap-1">{{ __('From') }} <input type="date" name="from" value="{{ $from->toDateString() }}" class="input py-1 text-sm"></label>
            <label class="flex items-center gap-1">{{ __('To') }} <input type="date" name="to" value="{{ $to->toDateString() }}" class="input py-1 text-sm"></label>
            <button class="btn btn-secondary btn-sm">{{ __('Show') }}</button>
        </form>
    </x-slot:toolbar>

    @if ($days->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No tests or exams are scheduled for this section in these dates.') }}</p>
    @else
        <table class="text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th class="w-1/5 px-2 py-1.5 text-left">{{ __('Date') }}</th>
                    <th class="w-16 px-2 py-1.5 text-left">{{ __('Time') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Subject') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Test') }}</th>
                    <th class="px-2 py-1.5 text-right">{{ __('Out of') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Teacher') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($days as $date => $tests)
                    @foreach ($tests as $test)
                        <tr @class(['bg-amber-50' => $tests->count() > 1])>
                            @if ($loop->first)
                                <td class="px-2 py-1.5 align-top font-semibold" rowspan="{{ $tests->count() }}">
                                    {{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('D, M j') }}
                                    @if ($tests->count() > 1)<br><span class="font-normal text-amber-800">{{ __(':count tests', ['count' => $tests->count()]) }}</span>@endif
                                </td>
                            @endif
                            <td class="px-2 py-1.5 tabular-nums">{{ $school->local($test->scheduled_at, 'H:i') }}</td>
                            <td class="px-2 py-1.5">{{ $test->offering->subject->name }}</td>
                            <td class="px-2 py-1.5">{{ $test->title }} <span class="text-slate-500">({{ $test->assessment_type->label() }})</span></td>
                            <td class="px-2 py-1.5 text-right tabular-nums">{{ $test->max_score === null ? '' : (float) $test->max_score }}</td>
                            <td class="px-2 py-1.5">{{ $test->offering->teacher?->user?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="mt-4 text-[11px] text-slate-600">{{ __('Only tests their teachers have scheduled are listed; drafts are not.') }}</p>
</x-layouts.print>
