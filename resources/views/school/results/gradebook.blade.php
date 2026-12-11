@php
    use App\Domains\Grading\Enums\ResultStatus;
    $state = $results->isEmpty() ? null : ($results->pluck('status')->unique()->count() === 1 ? $results->first()->status : null);
@endphp
<x-layouts.app :title="'Gradebook · '.$offering->label()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <a href="{{ route('school.classes.show', $offering) }}" class="text-sm text-indigo-700 hover:underline">← {{ $offering->label() }}</a>
        <form method="GET" class="flex items-end gap-2">
            <x-select label="Term" name="term_id" onchange="this.form.submit()">
                @foreach ($terms as $t)
                    <option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>
                @endforeach
            </x-select>
            <noscript><x-button>Show</x-button></noscript>
        </form>
    </div>

    @if ($term === null)
        <x-empty-state title="No terms yet">Add terms to the academic year first.</x-empty-state>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
            <span class="text-slate-600">Results:</span>
            @if ($state)
                <x-badge :color="$state->color()">{{ $state->label() }}</x-badge>
            @else
                <span class="text-slate-500">not calculated</span>
            @endif
            @if ($state === null || $state === ResultStatus::Draft)
                <form method="POST" action="{{ route('school.classes.results.calculate', $offering) }}">
                    @csrf <input type="hidden" name="term_id" value="{{ $term->id }}">
                    <x-button>{{ $results->isEmpty() ? 'Calculate results' : 'Recalculate' }}</x-button>
                </form>
            @endif
            @can('results.approve')
                @foreach (['approve' => [ResultStatus::Draft, 'Approve'], 'return' => [ResultStatus::Approved, 'Return to draft'], 'publish' => [ResultStatus::Approved, 'Publish to students']] as $action => [$from, $label])
                    @if ($state === $from)
                        <form method="POST" action="{{ route('school.classes.results.transition', $offering) }}">
                            @csrf <input type="hidden" name="term_id" value="{{ $term->id }}"> <input type="hidden" name="action" value="{{ $action }}">
                            <button class="rounded-md border border-slate-300 bg-white px-4 py-2 hover:bg-slate-50">{{ $label }}</button>
                        </form>
                    @endif
                @endforeach
            @endcan
            <a href="{{ route('school.classes.assessments.create', [$offering, 'term_id' => $term->id]) }}" class="text-indigo-700 hover:underline">New assessment</a>
        </div>

        <form method="POST" action="{{ route('school.classes.results.remarks', $offering) }}">
            @csrf @method('PUT')
            <input type="hidden" name="term_id" value="{{ $term->id }}">
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Student</th>
                            @foreach ($assessments as $a)
                                <th class="px-3 py-2 font-medium">
                                    <a href="{{ route('school.assessments.show', $a) }}" class="text-indigo-700 hover:underline">{{ $a->title }}</a>
                                    <span class="block text-xs font-normal text-slate-500">/{{ (float) $a->max_score }} · w{{ (float) $a->weight }} · {{ $a->status->label() }}</span>
                                </th>
                            @endforeach
                            <th class="px-3 py-2 font-medium">%</th>
                            <th class="px-3 py-2 font-medium">Grade</th>
                            <th class="px-3 py-2 font-medium">Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($students as $student)
                            @php($result = $results->get($student->id))
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $student->fullName() }}</td>
                                @foreach ($assessments as $a)
                                    @php($m = $marks->get($student->id)?->get($a->id))
                                    <td class="px-3 py-2 tabular-nums">{{ $m ? ($m->is_absent ? 'Abs' : (float) $m->score) : '—' }}</td>
                                @endforeach
                                <td class="px-3 py-2 font-medium tabular-nums">{{ $result ? number_format((float) $result->percentage, 1) : '—' }}</td>
                                <td class="px-3 py-2">{{ $result?->grade_label ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    @if ($result)
                                        <input type="text" name="remarks[{{ $result->id }}]" value="{{ $result->teacher_remark }}" maxlength="255" aria-label="Remark for {{ $student->fullName() }}"
                                               class="w-56 rounded-md border border-slate-300 px-2 py-1" @disabled($result->status !== ResultStatus::Draft)>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $assessments->count() + 4 }}" class="px-4 py-6 text-center text-slate-500">No students are enrolled in this class.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($state === ResultStatus::Draft)
                <div class="mt-4"><x-button>Save remarks</x-button></div>
            @endif
        </form>
        <p class="mt-3 text-xs text-slate-500">Only graded or released assessments count. Absent counts as 0. The result is the weighted average of those assessments.</p>
    @endif
</x-layouts.app>
