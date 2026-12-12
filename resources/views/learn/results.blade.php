<x-layouts.app :title="__('My results')">
    @if ($reportCards->isNotEmpty())
        <x-panel :title="__('Report cards')" class="mb-6">
            <ul class="text-sm">
                @foreach ($reportCards as $card)
                    <li class="py-1"><a href="{{ \App\Http\Controllers\School\Assessment\ReportCardController::url($card) }}" class="text-indigo-700 hover:underline">{{ __(':term report card (PDF)', ['term' => $card->term->name]) }}</a></li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @forelse ($results as $termResults)
        <x-panel :title="__(':term results', ['term' => $termResults->first()->term->name])" class="mb-6">
            <x-table :headers="[__('Subject'), __('Score'), __('Grade'), __('Remark')]">
                @foreach ($termResults as $result)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $result->offering->subject->name }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ number_format((float) $result->percentage, 1) }} %</td>
                        <td class="px-4 py-2">{{ $result->grade_label ?? '—' }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $result->teacher_remark }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-panel>
    @empty
        <x-panel class="mb-6"><p class="text-sm text-slate-500">{{ __('No term results have been published yet.') }}</p></x-panel>
    @endforelse

    <div class="grid gap-6 lg:grid-cols-2">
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
        <x-panel :title="__('Assignment grades')">
            @forelse ($grades as $grade)
                @php($assignment = $grade->submission->assignment)
                <p class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                    <a href="{{ route('learn.assignments.show', $assignment) }}" class="text-indigo-700 hover:underline">{{ $assignment->title }}</a>
                    <span class="tabular-nums">{{ (float) $grade->score }} / {{ (float) $assignment->max_score }}</span>
                </p>
            @empty
                <p class="text-sm text-slate-500">{{ __('No grades released yet.') }}</p>
            @endforelse
        </x-panel>
    </div>
</x-layouts.app>
