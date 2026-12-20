@php
    $statusLabel = ['strong' => __('Doing well'), 'on_track' => __('On track'), 'support' => __('Needs support')];
    $statusColor = ['strong' => 'green', 'on_track' => 'indigo', 'support' => 'red'];
    $barColor = ['strong' => 'bg-green-600', 'on_track' => 'bg-indigo-600', 'support' => 'bg-red-600'];
    $toneDot = ['concern' => 'bg-red-500', 'watch' => 'bg-amber-500', 'info' => 'bg-indigo-500', 'good' => 'bg-green-600'];
    $o = $report['overall'];
    $att = $report['attendance'];
    $hw = $report['homework'];
    $online = $report['online'];
    $print ??= false;
    $change = fn ($v) => $v === null ? '—' : ($v > 0 ? '▲ +'.$v : ($v < 0 ? '▼ '.$v : '＝ 0'));
    $changeClass = fn ($v) => $v === null ? 'text-slate-400' : ($v >= 3 ? 'text-green-700' : ($v <= -3 ? 'text-red-700' : 'text-slate-600'));
@endphp

@unless ($print)
    <div class="mb-6 flex flex-wrap items-center gap-2 text-sm">
        @foreach ($report['terms'] as $t)
            <a href="{{ $termUrl($t) }}" class="rounded-full border px-3 py-1 {{ $t->id === $report['term']->id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">{{ $t->name }}</a>
        @endforeach
        @isset($printUrl)
            <a href="{{ $printUrl }}" class="ml-auto text-indigo-700 hover:underline">{{ __('Print or save as PDF') }}</a>
        @endisset
    </div>
@endunless

<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-panel>
        <p class="text-sm text-slate-500">{{ __('Average this term') }}</p>
        <p class="mt-1 text-3xl font-semibold tabular-nums">{{ $o['average'] !== null ? $o['average'].'%' : '—' }}</p>
        <p class="mt-1 text-xs text-slate-500">
            @if ($o['classAverage'] !== null){{ __('Class :average%', ['average' => $o['classAverage']]) }}@endif
            @if ($o['previous'] !== null) · <span class="{{ $changeClass(round($o['average'] - $o['previous'], 1)) }}">{{ __(':change since :term', ['change' => $change(round($o['average'] - $o['previous'], 1)), 'term' => $report['previousTerm']->name]) }}</span>@endif
        </p>
        @if ($o['status'])<x-badge :color="$statusColor[$o['status']]" class="mt-2">{{ $statusLabel[$o['status']] }}</x-badge>@endif
    </x-panel>
    <x-panel>
        <p class="text-sm text-slate-500">{{ __('Attendance') }}</p>
        <p class="mt-1 text-3xl font-semibold tabular-nums {{ $att['rate'] !== null && $att['rate'] < \App\Domains\Reporting\StudentProgress::ATTENDANCE_WATCH ? 'text-red-700' : '' }}">{{ $att['rate'] !== null ? $att['rate'].'%' : '—' }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ __(':absent absent · :late late · :excused excused', ['absent' => $att['absent'], 'late' => $att['late'], 'excused' => $att['excused']]) }}</p>
    </x-panel>
    <x-panel>
        <p class="text-sm text-slate-500">{{ __('Homework handed in') }}</p>
        <p class="mt-1 text-3xl font-semibold tabular-nums">{{ $hw['set'] > 0 ? $hw['submitted'].' / '.$hw['set'] : '—' }}</p>
        <p class="mt-1 text-xs {{ $hw['missing'] > 0 ? 'font-medium text-red-700' : 'text-slate-500' }}">{{ __(':missing missing · :late late', ['missing' => $hw['missing'], 'late' => $hw['late']]) }}</p>
    </x-panel>
    <x-panel>
        <p class="text-sm text-slate-500">{{ __('Online lessons') }}</p>
        <p class="mt-1 text-3xl font-semibold tabular-nums">{{ $online['percent'] !== null ? $online['percent'].'%' : '—' }}</p>
        <p class="mt-1 text-xs text-slate-500">
            {{ __(':done of :total lessons', ['done' => $online['completed'], 'total' => $online['lessons']]) }}
            @if ($online['checkAverage'] !== null) · {{ __('checks :average%', ['average' => $online['checkAverage']]) }}@endif
        </p>
    </x-panel>
</div>

@if ($report['advice'] !== [])
    <x-panel :title="__('What to do next')" class="mb-6">
        <ul class="space-y-2 text-sm">
            @foreach ($report['advice'] as $item)
                <li class="flex items-start gap-3"><span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $toneDot[$item['tone']] }}" aria-hidden="true"></span><span>{{ $item['text'] }}</span></li>
            @endforeach
        </ul>
    </x-panel>
@endif

<x-panel :title="__('Subjects')" :description="__('Averages of released marks this term, weighted like the report card. The dark line on each bar is the class average. In the small charts, the dashed line is the class and the red line the pass mark.')" class="mb-6">
    @if ($report['subjects']->isEmpty())
        <p class="text-sm text-slate-500">{{ __('No marks have been released for this term yet.') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">{{ __('Subject') }}</th>
                        <th class="py-2 pr-3">{{ __('Average') }}</th>
                        <th class="py-2 pr-3">{{ __('Class') }}</th>
                        @if ($report['previousTerm'])<th class="py-2 pr-3">{{ __('Since :term', ['term' => $report['previousTerm']->name]) }}</th>@endif
                        <th class="py-2 pr-3">{{ __('Marks over time') }}</th>
                        <th class="py-2 pr-3">{{ __('Homework') }}</th>
                        <th class="py-2">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($report['subjects'] as $s)
                        <tr class="align-middle">
                            <td class="py-3 pr-3">
                                <p class="font-medium">{{ $s['subject'] }}</p>
                                @if ($s['teacher'])<p class="text-xs text-slate-500">{{ $s['teacher'] }}</p>@endif
                            </td>
                            <td class="w-44 py-3 pr-3">
                                @if ($s['average'] !== null)
                                    <div class="flex items-center gap-2">
                                        <span class="w-12 font-semibold tabular-nums">{{ $s['average'] }}%</span>
                                        <span class="relative h-2 flex-1 rounded-full bg-slate-100">
                                            <span class="absolute inset-y-0 left-0 rounded-full {{ $barColor[$s['status']] }}" style="width: {{ min(100, $s['average']) }}%"></span>
                                            @if ($s['classAverage'] !== null)
                                                <span class="absolute -top-1 h-4 w-0.5 bg-slate-500" style="left: {{ min(100, $s['classAverage']) }}%" title="{{ __('Class :average%', ['average' => $s['classAverage']]) }}"></span>
                                            @endif
                                        </span>
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3 tabular-nums text-slate-600">{{ $s['classAverage'] !== null ? $s['classAverage'].'%' : '—' }}</td>
                            @if ($report['previousTerm'])<td class="py-3 pr-3 tabular-nums {{ $changeClass($s['change']) }}">{{ $change($s['change']) }}</td>@endif
                            <td class="py-3 pr-3">@if ($s['marks']->isNotEmpty())@include('progress._spark', ['marks' => $s['marks'], 'passMark' => $report['passMark']])@endif</td>
                            <td class="py-3 pr-3 tabular-nums {{ $s['homework']['missing'] > 0 ? 'text-red-700' : 'text-slate-600' }}">{{ $s['homework']['set'] > 0 ? $s['homework']['submitted'].' / '.$s['homework']['set'] : '—' }}</td>
                            <td class="py-3">@if ($s['status'])<x-badge :color="$statusColor[$s['status']]">{{ $statusLabel[$s['status']] }}</x-badge>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <details class="mt-4 text-sm" @if ($print) open @endif>
            <summary class="cursor-pointer font-medium text-indigo-700">{{ __('Every mark this term') }}</summary>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach ($report['subjects']->filter(fn ($s) => $s['marks']->isNotEmpty()) as $s)
                    <div>
                        <h3 class="mb-1 font-semibold">{{ $s['subject'] }}</h3>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($s['marks'] as $m)
                                <li class="flex justify-between gap-3 py-1.5">
                                    <span>{{ $m['title'] }} <span class="text-xs text-slate-500">· {{ $m['type'] }}@if ($m['date']) · {{ $m['date']->translatedFormat('M j') }}@endif</span></span>
                                    <span class="tabular-nums"><span class="font-medium">{{ $m['percent'] }}%</span>@if ($m['classPercent'] !== null) <span class="text-xs text-slate-500">({{ __('class :average%', ['average' => $m['classPercent']]) }})</span>@endif</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</x-panel>

<div class="mb-6 grid gap-6 lg:grid-cols-3">
    <x-panel :title="__('Attendance by month')">
        @if ($att['months']->isEmpty())
            <p class="text-sm text-slate-500">{{ __('No registers this term yet.') }}</p>
        @else
            <div class="flex h-32 items-end gap-3">
                @foreach ($att['months'] as $m)
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-xs tabular-nums text-slate-600">{{ $m['rate'] }}%</span>
                        <span class="w-full max-w-10 rounded-t {{ $m['rate'] < \App\Domains\Reporting\StudentProgress::ATTENDANCE_WATCH ? 'bg-amber-500' : 'bg-indigo-500' }}" style="height: {{ max(4, (int) round($m['rate'] * 0.8)) }}px"></span>
                        <span class="text-xs text-slate-500">{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </x-panel>

    <x-panel :title="__('Strengths and areas to work on')">
        <p class="mb-1 text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Strengths') }}</p>
        <p class="mb-3 flex flex-wrap gap-1 text-sm">
            @forelse ($report['strengths'] as $subject)<x-badge color="green">{{ $subject }}</x-badge>@empty<span class="text-slate-500">—</span>@endforelse
        </p>
        <p class="mb-1 text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('To work on') }}</p>
        <p class="flex flex-wrap gap-1 text-sm">
            @forelse ($report['toWorkOn'] as $subject)<x-badge color="red">{{ $subject }}</x-badge>@empty<span class="text-slate-500">—</span>@endforelse
        </p>
        <p class="mt-4 text-sm text-slate-600">{{ __('Notes from teachers this term: :praise praise, :concern concerns.', ['praise' => $report['behaviour']['praise'], 'concern' => $report['behaviour']['concern']]) }}</p>
    </x-panel>

    <x-panel :title="__('Coming tests')">
        <ul class="space-y-1 text-sm">
            @forelse ($report['upcoming'] as $test)
                <li class="flex justify-between gap-2"><span>{{ $test->offering->subject->name }} · {{ $test->title }}</span><span class="text-slate-500">{{ $school->local($test->scheduled_at, 'M j') }}</span></li>
            @empty
                <li class="text-slate-500">{{ __('None in the next three weeks.') }}</li>
            @endforelse
        </ul>
    </x-panel>
</div>
