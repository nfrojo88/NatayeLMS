<x-layouts.app :title="__('Year-end results')" :subtitle="__('Each term\'s average, the yearly average and whether each student is promoted or repeats the grade.')">
    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <x-select :label="__('Section')" name="section_id" :placeholder="__('Choose a section')" data-auto-submit>
            @foreach ($sections as $s)
                <option value="{{ $s->id }}" @selected($section?->id === $s->id)>{{ $s->label() }}</option>
            @endforeach
        </x-select>
        <x-button>{{ __('Show') }}</x-button>
        <a href="{{ route('school.report-cards.index', array_filter(['section_id' => $section?->id])) }}" class="pb-2.5 text-sm text-indigo-700 hover:underline">{{ __('Report cards') }}</a>
    </form>

    @if ($year === null)
        <x-empty-state icon="calendar" :title="__('No current academic year')" />
    @elseif ($section === null)
        <x-empty-state icon="document" :title="__('Choose a section to see its year-end results')" />
    @elseif ($students->isEmpty())
        <x-empty-state icon="users" :title="__('No students in this section yet')" />
    @else
        <p class="mb-4 max-w-3xl text-sm text-slate-600">
            {{ __('The yearly average is the mean of the term averages from published results. Promotion is suggested when every term has results and the yearly average is at least :mark%. Nothing changes until you save a decision.', ['mark' => rtrim(rtrim(number_format($passMark, 2), '0'), '.')]) }}
        </p>

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('school.year-end.accept', $section) }}" data-confirm="{{ __('Save the suggested decision for every student who has none yet?') }}">
                @csrf
                <button class="btn btn-secondary">{{ __('Accept suggestions for undecided students') }}</button>
            </form>
            @can('students.manage')
                <a href="{{ route('school.students.promote', ['from_section_id' => $section->id]) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Promote students') }}</a>
            @endcan
        </div>

        <form method="POST" action="{{ route('school.year-end.update', $section) }}">
            @csrf @method('PUT')
            <div class="card overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Student') }}</th>
                            @foreach ($terms as $term)
                                <th class="whitespace-nowrap px-3 py-2 text-right">{{ $term->name }}</th>
                            @endforeach
                            <th class="px-4 py-2 text-right">{{ __('Year') }}</th>
                            <th class="px-4 py-2">{{ __('Suggested') }}</th>
                            <th class="px-4 py-2">{{ __('Decision') }}</th>
                            <th class="px-4 py-2">{{ __('Note') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($students as $student)
                            @php($row = $rows->get($student->id))
                            @php($decision = $decisions->get($student->id))
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-medium">{{ $student->fullName() }}</p>
                                    <p class="text-xs text-slate-500">{{ $student->admission_number }}</p>
                                </td>
                                @foreach ($terms as $term)
                                    <td class="px-4 py-3 text-right tabular-nums">{{ ($row['terms'][$term->id] ?? null) === null ? '—' : number_format($row['terms'][$term->id], 1).'%' }}</td>
                                @endforeach
                                <td class="px-4 py-3 text-right font-semibold tabular-nums {{ $row['average'] !== null && $row['average'] < $passMark ? 'text-red-700' : '' }}">
                                    {{ $row['average'] === null ? '—' : number_format($row['average'], 1).'%' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['suggested'])
                                        <x-badge :color="$row['suggested']->color()">{{ $row['suggested']->label() }}</x-badge>
                                    @else
                                        <span class="whitespace-nowrap text-xs text-slate-500">{{ __('Waiting for results') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <select name="rows[{{ $student->id }}][outcome]" class="input w-40 py-1.5 pr-8 text-sm" aria-label="{{ __('Decision for :name', ['name' => $student->fullName()]) }}">
                                        <option value="">{{ __('Not decided') }}</option>
                                        @foreach ($outcomes as $outcome)
                                            <option value="{{ $outcome->value }}" @selected(old("rows.{$student->id}.outcome", $decision?->outcome?->value) === $outcome->value)>{{ $outcome->label() }}</option>
                                        @endforeach
                                    </select>
                                    @if ($decision && $decision->average !== null && $row['average'] !== null && (float) $decision->average !== (float) $row['average'])
                                        <p class="mt-1 text-xs text-amber-700">{{ __('Decided on :average%', ['average' => number_format((float) $decision->average, 1)]) }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" name="rows[{{ $student->id }}][note]" maxlength="255" value="{{ old("rows.{$student->id}.note", $decision?->note) }}" class="input w-44 py-1.5 text-sm"
                                        aria-label="{{ __('Note for :name', ['name' => $student->fullName()]) }}">
                                    @error("rows.{$student->id}.note")<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                <x-button>{{ __('Save decisions') }}</x-button>
            </div>
        </form>
    @endif
</x-layouts.app>
