<x-layouts.app :title="__('Promote students')">
    <p class="mb-6 max-w-2xl text-sm text-slate-600">
        {{ __('Promotion closes each chosen student\'s enrollment in the current section and enrolls them in a section of a later academic year.') }}
    </p>

    <form method="GET" class="mb-6 flex items-end gap-3">
        <x-select :label="__('From section')" name="from_section_id" required>
            <option value="">{{ __('Choose…') }}</option>
            @foreach ($sections as $section)
                <option value="{{ $section->id }}" @selected($from?->id === $section->id)>{{ $section->academicYear->name }} · {{ $section->label() }}</option>
            @endforeach
        </x-select>
        <x-button>{{ __('Show students') }}</x-button>
    </form>

    @if ($from)
        @if ($roster->isEmpty())
            <x-empty-state :title="__('No active students in this section')" />
        @else
            <form method="POST" action="{{ route('school.students.promote.store') }}" class="max-w-2xl space-y-4">
                @csrf
                <input type="hidden" name="from_section_id" value="{{ $from->id }}">
                <x-panel :title="__('Students in :section (:year)', ['section' => $from->label(), 'year' => $from->academicYear->name])">
                    @if ($decisions->isNotEmpty())
                        <p class="mb-3 text-xs text-slate-500">{{ __('Students marked "Repeats the grade" in year-end results are not selected.') }}</p>
                    @endif
                    <ul class="space-y-1 text-sm">
                        @foreach ($roster as $enrollment)
                            <li>
                                <label class="flex items-center gap-2">
                                    @php($decision = $decisions->get($enrollment->student_id))
                                    <input type="checkbox" name="students[]" value="{{ $enrollment->student_id }}" @checked($decision?->outcome !== \App\Domains\Grading\Enums\YearEndOutcome::Repeats) class="rounded border-slate-300">
                                    {{ $enrollment->student->fullName() }} <span class="font-medium tabular-nums tracking-tight text-xs text-slate-500">{{ $enrollment->student->admission_number }}</span>
                                    @if ($decision)
                                        <x-badge :color="$decision->outcome->color()">{{ $decision->outcome->label() }}</x-badge>
                                    @endif
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>
                <x-select :label="__('Promote to section')" name="to_section_id" required>
                    @foreach ($sections->filter(fn ($s) => $s->academicYear->start_date->gt($from->academicYear->start_date)) as $section)
                        <option value="{{ $section->id }}">{{ $section->academicYear->name }} · {{ $section->label() }}</option>
                    @endforeach
                </x-select>
                <x-button>{{ __('Promote selected students') }}</x-button>
            </form>
        @endif
    @endif
</x-layouts.app>
