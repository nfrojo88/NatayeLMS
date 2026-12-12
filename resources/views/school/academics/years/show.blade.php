<x-layouts.app :title="__('Academic year :name', ['name' => $year->name])">
    @include('school.academics._nav')

    <div class="mb-6 flex flex-wrap items-center gap-3 text-sm">
        <span>{{ $year->start_date->translatedFormat('M j, Y') }} – {{ $year->end_date->translatedFormat('M j, Y') }}</span>
        <x-badge>{{ $year->status->label() }}</x-badge>
        @if ($year->is_current) <x-badge color="green">{{ __('Current year') }}</x-badge> @endif

        @can('academics.manage')
            @unless ($year->is_current)
                <form method="POST" action="{{ route('school.academics.years.current', $year) }}">
                    @csrf
                    <x-button>{{ __('Make current year') }}</x-button>
                </form>
            @endunless
            <form method="POST" action="{{ route('school.academics.years.status', $year) }}" class="flex items-center gap-2">
                @csrf @method('PATCH')
                <select name="status" class="rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    @foreach (\App\Domains\Academics\Enums\AcademicYearStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected($year->status === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button class="text-indigo-700 hover:underline">{{ __('Change status') }}</button>
            </form>
        @endcan
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Terms')">
            @if ($year->terms->isEmpty())
                <p class="mb-4 text-sm text-slate-500">{{ __('No terms yet.') }}</p>
            @else
                <ul class="mb-4 divide-y divide-slate-100 text-sm">
                    @foreach ($year->terms as $term)
                        <li class="flex items-center justify-between py-2">
                            <span><span class="font-medium">{{ $term->name }}</span> · {{ $term->start_date->translatedFormat('M j') }} – {{ $term->end_date->translatedFormat('M j, Y') }}</span>
                            @can('academics.manage')
                                <form method="POST" action="{{ route('school.academics.terms.destroy', [$year, $term]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
            @can('academics.manage')
                <form method="POST" action="{{ route('school.academics.terms.store', $year) }}" class="grid gap-3 sm:grid-cols-3">
                    @csrf
                    <x-field :label="__('Term name')" name="name" required :placeholder="__('Semester 1')" />
                    <x-field :label="__('Starts')" name="start_date" type="date" required />
                    <x-field :label="__('Ends')" name="end_date" type="date" required />
                    <div class="sm:col-span-3"><x-button>{{ __('Add term') }}</x-button></div>
                </form>
            @endcan
        </x-panel>

        <x-panel :title="__('Sections')">
            @if ($sections->isEmpty())
                <p class="mb-4 text-sm text-slate-500">{{ __('No sections yet.') }}</p>
            @else
                <ul class="mb-4 divide-y divide-slate-100 text-sm">
                    @foreach ($sections as $section)
                        <li class="flex items-center justify-between py-2">
                            <a href="{{ route('school.academics.sections.show', $section) }}" class="text-indigo-700 hover:underline">{{ $section->label() }}</a>
                            <span class="text-slate-500">{{ $section->active_enrollments_count }}{{ $section->capacity ? ' / '.$section->capacity : '' }} {{ __('students') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            @can('academics.manage')
                @if ($grades->isEmpty())
                    <p class="text-sm text-slate-500">{!! __('Add grades under :link first.', ['link' => '<a href="'.e(route('school.academics.structure')).'" class="text-indigo-700 hover:underline">'.e(__('Levels & grades')).'</a>']) !!}</p>
                @else
                    <form method="POST" action="{{ route('school.academics.sections.store') }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="academic_year_id" value="{{ $year->id }}">
                        <x-select :label="__('Grade')" name="grade_id" required>
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}" @selected(old('grade_id') == $grade->id)>{{ $grade->name }}</option>
                            @endforeach
                        </x-select>
                        <x-field :label="__('Section name')" name="name" required :placeholder="__('A')" />
                        <x-field :label="__('Capacity')" name="capacity" type="number" min="1" />
                        <x-field :label="__('Room')" name="room" />
                        <div class="sm:col-span-2"><x-button>{{ __('Add section') }}</x-button></div>
                    </form>
                @endif
            @endcan
        </x-panel>
    </div>
</x-layouts.app>
