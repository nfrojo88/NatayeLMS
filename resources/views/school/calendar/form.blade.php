<x-layouts.app :title="$event->exists ? __('Edit calendar event') : __('Add to calendar')">
    <p class="mb-4 text-sm"><a href="{{ route('school.calendar.index', ['month' => $event->starts_on->format('Y-m')]) }}" class="text-indigo-700 hover:underline">← {{ __('Calendar') }}</a></p>

    <x-panel class="max-w-2xl">
        <form method="POST" action="{{ $event->exists ? route('school.calendar.update', $event) : route('school.calendar.store') }}" class="space-y-4">
            @csrf
            @if ($event->exists) @method('PUT') @endif

            <x-field :label="__('Title')" name="title" :value="$event->title" maxlength="150" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-select :label="__('Type')" name="category" required>
                    @foreach (\App\Domains\Calendar\Enums\EventCategory::cases() as $category)
                        <option value="{{ $category->value }}" @selected(old('category', $event->category?->value) === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </x-select>
                <x-select :label="__('Who sees it')" name="audience" required>
                    @foreach (\App\Domains\Calendar\Enums\EventAudience::cases() as $audience)
                        <option value="{{ $audience->value }}" @selected(old('audience', $event->audience?->value) === $audience->value)>{{ $audience->label() }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('First day')" name="starts_on" type="date" :value="$event->starts_on?->toDateString()" required />
                <x-field :label="__('Last day')" name="ends_on" type="date" :value="$event->ends_on?->toDateString()" />
            </div>
            <p class="text-xs text-slate-500">{{ __('Holidays and closures are days without classes: teachers are not asked for attendance, and everyone in the school sees them.') }}</p>

            <x-textarea :label="__('Details (optional)')" name="description" :value="$event->description" rows="4" maxlength="2000" />

            <div class="flex flex-wrap items-center gap-3">
                <x-button>{{ __('Save') }}</x-button>
            </div>
        </form>

        @if ($event->exists)
            <form method="POST" action="{{ route('school.calendar.destroy', $event) }}" class="mt-6 border-t border-slate-100 pt-4" onsubmit="return confirm(@js(__('Remove this event from the calendar?')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-700 hover:underline">{{ __('Remove from the calendar') }}</button>
            </form>
        @endif
    </x-panel>
</x-layouts.app>
