<x-layouts.app title="My results">
    @if ($reportCards->isNotEmpty())
        <x-panel title="Report cards" class="mb-6">
            <ul class="text-sm">
                @foreach ($reportCards as $card)
                    <li class="py-1"><a href="{{ \App\Http\Controllers\School\Assessment\ReportCardController::url($card) }}" class="text-indigo-700 hover:underline">{{ $card->term->name }} report card (PDF)</a></li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @forelse ($results as $termResults)
        <x-panel :title="$termResults->first()->term->name.' results'" class="mb-6">
            <x-table :headers="['Subject', 'Score', 'Grade', 'Remark']">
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
        <x-panel class="mb-6"><p class="text-sm text-slate-500">No term results have been published yet.</p></x-panel>
    @endforelse

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel title="Test and quiz marks">
            @forelse ($marks as $mark)
                <p class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                    <span>{{ $mark->assessment->title }} <span class="text-slate-500">· {{ $mark->assessment->offering->subject->name }}</span></span>
                    <span class="tabular-nums">{{ $mark->is_absent ? 'Absent' : (float) $mark->score.' / '.(float) $mark->assessment->max_score }}</span>
                </p>
            @empty
                <p class="text-sm text-slate-500">No marks released yet.</p>
            @endforelse
        </x-panel>
        <x-panel title="Assignment grades">
            @forelse ($grades as $grade)
                @php($assignment = $grade->submission->assignment)
                <p class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                    <a href="{{ route('learn.assignments.show', $assignment) }}" class="text-indigo-700 hover:underline">{{ $assignment->title }}</a>
                    <span class="tabular-nums">{{ (float) $grade->score }} / {{ (float) $assignment->max_score }}</span>
                </p>
            @empty
                <p class="text-sm text-slate-500">No grades released yet.</p>
            @endforelse
        </x-panel>
    </div>
</x-layouts.app>
