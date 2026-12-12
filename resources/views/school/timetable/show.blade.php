<x-layouts.app :title="__('Timetable').' · '.$section->label()">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.academics.sections.show', $section) }}" class="text-indigo-700 hover:underline">← {{ $section->label() }}, {{ $section->academicYear->name }}</a>
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @if ($entries->isEmpty())
                <x-empty-state :title="__('No periods yet')">{{ __('Add lesson periods for this section\'s subjects.') }}</x-empty-state>
            @else
                @foreach (\App\Domains\Timetable\Models\TimetableEntry::DAYS as $day => $englishName)
                    @continue(! $entries->has($day))
                    <x-panel :title="\App\Domains\Timetable\Models\TimetableEntry::dayName($day)">
                        <ul class="divide-y divide-slate-100 text-sm">
                            @foreach ($entries[$day] as $entry)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <span class="font-medium tabular-nums tracking-tight text-xs">{{ substr($entry->starts_at, 0, 5) }}–{{ substr($entry->ends_at, 0, 5) }}</span>
                                    <span class="flex-1 font-medium">{{ $entry->subject->name }}</span>
                                    <span class="text-slate-600">{{ $entry->teacher?->user->name ?? __('No teacher') }}</span>
                                    <span class="text-slate-500">{{ $entry->room ? __('Room :room', ['room' => $entry->room]) : '' }}</span>
                                    @can('timetable.manage')
                                        <form method="POST" action="{{ route('school.timetable.destroy', [$section, $entry]) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    </x-panel>
                @endforeach
            @endif
        </div>

        @can('timetable.manage')
            <x-panel :title="__('Add period')">
                @if ($offerings->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('Add subjects to this section first.') }}</p>
                @else
                    <form method="POST" action="{{ route('school.timetable.store', $section) }}" class="space-y-4">
                        @csrf
                        <x-select :label="__('Subject')" name="class_offering_id" required>
                            @foreach ($offerings as $offering)
                                <option value="{{ $offering->id }}" @selected(old('class_offering_id') == $offering->id)>{{ $offering->subject->name }} — {{ $offering->teacher?->user->name ?? __('No teacher') }}</option>
                            @endforeach
                        </x-select>
                        <x-select :label="__('Day')" name="day_of_week" required>
                            @foreach (\App\Domains\Timetable\Models\TimetableEntry::DAYS as $day => $englishName)
                                <option value="{{ $day }}" @selected(old('day_of_week') == $day)>{{ \App\Domains\Timetable\Models\TimetableEntry::dayName($day) }}</option>
                            @endforeach
                        </x-select>
                        <div class="grid grid-cols-2 gap-3">
                            <x-field :label="__('Starts')" name="starts_at" type="time" required />
                            <x-field :label="__('Ends')" name="ends_at" type="time" required />
                        </div>
                        <x-field :label="__('Room')" name="room" :value="$section->room" />
                        <x-button>{{ __('Add period') }}</x-button>
                    </form>
                @endif
            </x-panel>
        @endcan
    </div>
</x-layouts.app>
