{{-- Coming tests and exams (Decision #98). Expects $tests and $school. --}}
@if ($tests->isEmpty())
    <p class="text-sm text-slate-500">{{ __('No tests or exams in the next :days days.', ['days' => \App\Domains\Assessments\TestSchedule::DAYS_AHEAD]) }}</p>
@else
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($tests as $test)
            <li class="flex items-start justify-between gap-3 py-2">
                <div>
                    <p class="font-medium">{{ $test->offering->subject->name }} · {{ $test->title }}</p>
                    <p class="text-xs text-slate-500">{{ $test->assessment_type->label() }}@if ($test->max_score) · {{ __('out of :max', ['max' => (float) $test->max_score]) }}@endif</p>
                </div>
                <span class="whitespace-nowrap text-right text-xs font-medium text-slate-700">{{ $school->local($test->scheduled_at, 'D, M j') }}<br><span class="font-normal text-slate-500">{{ $school->local($test->scheduled_at, 'H:i') }}</span></span>
            </li>
        @endforeach
    </ul>
@endif
