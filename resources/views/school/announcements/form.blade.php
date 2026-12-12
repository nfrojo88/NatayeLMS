<x-layouts.app :title="$announcement->exists ? __('Edit announcement') : __('New announcement')">
    <p class="mb-4 text-sm"><a href="{{ route('school.announcements.manage') }}" class="text-indigo-700 hover:underline">← {{ __('Manage announcements') }}</a></p>

    <x-panel class="max-w-3xl">
        <form method="POST" action="{{ $announcement->exists ? route('school.announcements.update', $announcement) : route('school.announcements.store') }}" class="space-y-4">
            @csrf
            @if ($announcement->exists) @method('PUT') @endif

            <x-field :label="__('Title')" name="title" :value="$announcement->title" maxlength="200" required />
            <x-textarea :label="__('Message')" name="body" :value="$announcement->body" rows="8" required />

            <x-select :label="__('Audience')" name="audience_type" required>
                @foreach ($audiences as $audience)
                    <option value="{{ $audience->value }}" @selected(old('audience_type', $announcement->audience_type?->value) === $audience->value)>{{ $audience->label() }}</option>
                @endforeach
            </x-select>

            <fieldset>
                <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Classes') }} <span class="font-normal text-slate-500">{{ __('(for class announcements)') }}</span></legend>
                @if ($offerings->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No classes available in the current academic year.') }}</p>
                @else
                    <div class="grid max-h-56 gap-1 overflow-y-auto rounded-md border border-slate-200 p-3 text-sm sm:grid-cols-2">
                        @foreach ($offerings as $offering)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="offering_ids[]" value="{{ $offering->id }}" @checked($selectedOfferings->contains($offering->id))>
                                {{ $offering->label() }}
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('offering_ids') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                @error('offering_ids.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </fieldset>

            <x-field :label="__('Show until (optional)')" name="expires_at" type="datetime-local" :value="$announcement->expires_at?->copy()->setTimezone($currentSchool->timezone ?: config('app.timezone'))->format('Y-m-d\TH:i')" />

            <div class="flex flex-wrap items-center gap-3">
                <x-button name="action" value="publish">{{ __('Publish now') }}</x-button>
                <button type="submit" name="action" value="save" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Save draft') }}</button>
                <span class="text-xs text-slate-500">{{ __('Publishing notifies the audience in the app and by email.') }}</span>
            </div>
            @error('status') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </form>
    </x-panel>
</x-layouts.app>
