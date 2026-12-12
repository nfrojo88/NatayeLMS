<x-layouts.app :title="__('Results')">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <p class="text-sm text-slate-600">{{ $year?->name ?? __('No current academic year') }}</p>
        @if ($terms->isNotEmpty())
            <form method="GET" class="flex items-end gap-2">
                <x-select :label="__('Term')" name="term_id" onchange="this.form.submit()">
                    @foreach ($terms as $t)
                        <option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </form>
        @endif
    </div>

    @if ($offerings->isEmpty())
        <x-empty-state :title="__('No classes')">{{ __('Set up the academic year, terms and class offerings first.') }}</x-empty-state>
    @else
        <x-table :headers="[__('Class'), __('Teacher'), __('Assessments graded'), __('Results')]">
            @foreach ($offerings as $offering)
                @php($rows = $states->get($offering->id))
                @php($g = $graded->get($offering->id))
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('school.classes.results', [$offering, 'term_id' => $term->id]) }}" class="text-indigo-700 hover:underline">{{ $offering->label() }}</a></td>
                    <td class="px-4 py-2 text-slate-600">{{ $offering->teacher?->user->name ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $g ? ((int) $g->final).' / '.$g->total : '0' }}</td>
                    <td class="px-4 py-2">
                        @if ($rows === null)
                            <span class="text-slate-400">{{ __('Not calculated') }}</span>
                        @else
                            @foreach ($rows as $row)
                                @php($status = \App\Domains\Grading\Enums\ResultStatus::from($row->status))
                                <x-badge :color="$status->color()">{{ $row->total }} {{ strtolower($status->label()) }}</x-badge>
                            @endforeach
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-layouts.app>
