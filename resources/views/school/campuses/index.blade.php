<x-layouts.app :title="__('Campuses')">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.settings.edit') }}" class="text-indigo-700 hover:underline">← {{ __('School settings') }}</a>
    </p>

    @unless ($school->setting('campuses_enabled'))
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('Campuses are turned off in the school settings, so campus choices are hidden on student and staff pages.') }}
        </div>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @forelse ($campuses as $campus)
                <x-panel>
                    <form method="POST" action="{{ route('school.campuses.update', $campus) }}" class="grid gap-3 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <x-field :label="__('Name')" name="name" :value="$campus->name" required />
                        <x-field :label="__('Code')" name="code" :value="$campus->code" required />
                        <x-field :label="__('Address')" name="address" :value="$campus->address" />
                        <x-select :label="__('Status')" name="status" required>
                            <option value="active" @selected($campus->isActive())>{{ __('Active') }}</option>
                            <option value="inactive" @selected(! $campus->isActive())>{{ __('Inactive') }}</option>
                        </x-select>
                        <div class="flex items-center gap-4 sm:col-span-2">
                            <x-button>{{ __('Save') }}</x-button>
                            <span class="text-sm text-slate-500">{{ __(':students students · :staff staff', ['students' => $campus->students_count, 'staff' => $campus->memberships_count]) }}</span>
                        </div>
                    </form>
                    @if ($campus->students_count === 0 && $campus->memberships_count === 0)
                        <form method="POST" action="{{ route('school.campuses.destroy', $campus) }}" class="mt-3" onsubmit="return confirm(@js(__('Remove this campus?')))">
                            @csrf @method('DELETE')
                            <button class="text-sm text-red-700 hover:underline">{{ __('Remove campus') }}</button>
                        </form>
                    @endif
                </x-panel>
            @empty
                <x-empty-state :title="__('No campuses yet')">{{ __('Add the school\'s sites, for example "Main campus" and "Bole branch".') }}</x-empty-state>
            @endforelse
        </div>

        <x-panel :title="__('Add a campus')">
            <form method="POST" action="{{ route('school.campuses.store') }}" class="space-y-3">
                @csrf
                <x-field :label="__('Name')" name="name" required />
                <x-field :label="__('Code')" name="code" required :placeholder="__('MAIN')" />
                <x-field :label="__('Address')" name="address" />
                <x-button>{{ __('Add campus') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
