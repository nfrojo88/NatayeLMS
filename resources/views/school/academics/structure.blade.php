<x-layouts.app :title="__('Academics')">
    @include('school.academics._nav')

    @if ($levels->isEmpty())
        <x-empty-state :title="__('No education levels yet')">
            {{ __('Start with the standard template (Primary Grades 1–8, Secondary Grades 9–12) or add your own levels.') }}
        </x-empty-state>
        @can('academics.manage')
            <form method="POST" action="{{ route('school.academics.structure.template') }}" class="mt-4 text-center">
                @csrf
                <x-button>{{ __('Use the standard template') }}</x-button>
            </form>
        @endcan
    @else
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($levels as $level)
                <x-panel :title="$level->name.' ('.$level->code.')'">
                    @if ($level->grades->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('No grades in this level.') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100 text-sm">
                            @foreach ($level->grades as $grade)
                                <li class="py-1.5">
                                    @can('academics.manage')
                                        <form method="POST" action="{{ route('school.academics.grades.update', $grade) }}" class="flex items-center gap-2">
                                            @csrf @method('PUT')
                                            <input name="name" value="{{ $grade->name }}" class="w-40 rounded border border-transparent px-2 py-1 hover:border-slate-300 focus:border-indigo-500">
                                            <button class="text-xs text-indigo-700 hover:underline">{{ __('Rename') }}</button>
                                        </form>
                                    @else
                                        {{ $grade->name }}
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            @endforeach
        </div>
    @endif

    @can('academics.manage')
        <div class="mt-6 grid gap-6 md:grid-cols-2">
            <x-panel :title="__('Add education level')">
                <form method="POST" action="{{ route('school.academics.levels.store') }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    <x-field :label="__('Name')" name="name" required :placeholder="__('Kindergarten')" />
                    <x-field :label="__('Code')" name="code" required :placeholder="__('KG')" />
                    <div class="sm:col-span-2"><x-button>{{ __('Add level') }}</x-button></div>
                </form>
            </x-panel>
            @if ($levels->isNotEmpty())
                <x-panel :title="__('Add grade')">
                    <form method="POST" action="{{ route('school.academics.grades.store') }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf
                        <x-select :label="__('Level')" name="education_level_id" required>
                            @foreach ($levels as $level)
                                <option value="{{ $level->id }}">{{ $level->name }}</option>
                            @endforeach
                        </x-select>
                        <x-field :label="__('Grade name')" name="name" required :placeholder="__('Grade 1')" />
                        <x-field :label="__('Grade number')" name="grade_number" type="number" min="0" max="20" />
                        <div class="sm:col-span-2"><x-button>{{ __('Add grade') }}</x-button></div>
                    </form>
                </x-panel>
            @endif
        </div>
    @endcan
</x-layouts.app>
