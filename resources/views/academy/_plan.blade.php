{{-- The study plan card. $plan (StudyPlan::summary), optional $compact. --}}
@php
    $percent = $plan['goal'] > 0 ? (int) min(100, round($plan['weekDone'] * 100 / $plan['goal'])) : 0;
@endphp
<div class="grid gap-3 sm:grid-cols-3">
    <div class="rounded-xl bg-brand-gradient p-4 text-white">
        <p class="text-xs font-medium uppercase tracking-wide opacity-80">{{ $plan['plan']->exam_level->label() }}</p>
        @if ($plan['daysLeft'] !== null)
            <p class="mt-1 text-3xl font-bold">{{ trans_choice('{0} Today|{1} :count day|[2,*] :count days', $plan['daysLeft']) }}</p>
            <p class="text-sm opacity-90">{{ $plan['daysLeft'] === 0 ? __('Good luck in your exam!') : __('to go · :date', ['date' => $plan['exam']->exam_on->translatedFormat('M j, Y')]) }}</p>
            @if ($plan['exam']->label) <p class="mt-1 text-xs opacity-80">{{ $plan['exam']->label }}</p> @endif
        @else
            <p class="mt-1 text-lg font-semibold">{{ __('Date not announced yet') }}</p>
            <p class="text-sm opacity-90">{{ __('Nataye adds it as soon as it is announced.') }}</p>
        @endif
    </div>
    <div class="card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('This week') }}</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $plan['weekDone'] }} <span class="text-base font-medium text-slate-500">/ {{ $plan['goal'] }}</span></p>
        <div class="mt-2 h-2 rounded-full bg-slate-100" role="presentation"><div class="h-2 rounded-full bg-green-500" style="width: {{ max(2, $percent) }}%"></div></div>
        <p class="mt-1 text-xs text-slate-500">{{ $plan['weekDone'] >= $plan['goal'] ? __('Goal reached. Well done!') : __('Lessons and practice sets finished') }}</p>
    </div>
    <div class="card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Study streak') }}</p>
        <p class="mt-1 text-2xl font-bold text-slate-900">🔥 {{ trans_choice('{0} 0 days|{1} :count day|[2,*] :count days', $plan['streak']) }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ $plan['studiedToday'] ? __('You studied today.') : ($plan['streak'] > 0 ? __('Study today to keep it going.') : __('Finish a lesson or a practice set to start one.')) }}</p>
    </div>
</div>
@if ($plan['nextLesson'] || $plan['nextSet'])
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        @if ($plan['nextLesson'])
            <a href="{{ route('academy.lessons.show', $plan['nextLesson']) }}" class="card flex items-center justify-between gap-3 p-4 text-sm hover:border-indigo-300">
                <span><span class="block text-xs text-slate-500">{{ __('Next lesson') }} · {{ $plan['nextLesson']->course->subject }}</span><span class="font-medium text-slate-900">{{ $plan['nextLesson']->title }}</span></span>
                <span class="text-indigo-700">▶</span>
            </a>
        @endif
        @if ($plan['nextSet'])
            <a href="{{ route('academy.practice.show', $plan['nextSet']) }}" class="card flex items-center justify-between gap-3 p-4 text-sm hover:border-indigo-300">
                <span><span class="block text-xs text-slate-500">{{ __('Practise next') }} · {{ $plan['nextSet']->kind->label() }}</span><span class="font-medium text-slate-900">{{ $plan['nextSet']->title }}</span></span>
                <span class="text-indigo-700">→</span>
            </a>
        @endif
    </div>
@endif
