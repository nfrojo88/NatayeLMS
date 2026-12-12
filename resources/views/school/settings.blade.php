<x-layouts.app title="School settings">
    <form method="POST" action="{{ route('school.settings.update') }}" class="max-w-2xl space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        @csrf @method('PUT')
        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="mb-2 font-semibold">Profile</legend>
            <x-field label="School name" name="name" :value="$school->name" required class="sm:col-span-2" />
            <x-field label="Email" name="email" type="email" :value="$school->email" />
            <x-field label="Phone" name="phone" :value="$school->phone" />
            <x-field label="Website" name="website" type="url" :value="$school->website" />
            <x-field label="Address" name="address" :value="$school->address" />
            <x-field label="City" name="city" :value="$school->city" />
            <x-field label="Country" name="country" :value="$school->country" />
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">Time zone</span>
                <select name="timezone" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $school->timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">Default language</span>
                <select name="settings[default_locale]" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach (\App\Domains\Localization\Locales::SUPPORTED as $code => $name)
                        <option value="{{ $code }}" @selected(old('settings.default_locale', $school->setting('default_locale')) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs text-slate-500">Used for members who have not chosen a language themselves.</span>
            </label>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="mb-2 font-semibold">Features</legend>
            <input type="hidden" name="settings[campuses_enabled]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[campuses_enabled]" value="1" @checked(old('settings.campuses_enabled', $school->setting('campuses_enabled'))) class="rounded border-slate-300">
                This school has more than one campus
            </label>
            <p class="ml-6 text-xs"><a href="{{ route('school.campuses.index') }}" class="text-indigo-700 hover:underline">Manage campuses</a></p>
            <input type="hidden" name="settings[allow_late_submissions]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[allow_late_submissions]" value="1" @checked(old('settings.allow_late_submissions', $school->setting('allow_late_submissions'))) class="rounded border-slate-300">
                Accept late assignment submissions
            </label>
        </fieldset>

        <x-button>Save settings</x-button>
    </form>

    <section class="mt-6 max-w-2xl rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="mb-4 font-semibold">Logo</h2>
        <div class="flex flex-wrap items-start gap-6">
            @if ($school->logo_path)
                <img src="{{ route('school.logo', ['v' => $school->updated_at?->timestamp]) }}" alt="School logo" class="h-20 w-20 rounded border border-slate-200 object-contain">
            @endif
            <div class="space-y-3">
                <form method="POST" action="{{ route('school.logo.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-field label="Logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" required />
                    <p class="text-xs text-slate-500">Shown in the header and on report cards. PNG with a transparent background works best.</p>
                    <x-button>Upload logo</x-button>
                </form>
                @if ($school->logo_path)
                    <form method="POST" action="{{ route('school.logo.destroy') }}">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-700 hover:underline">Remove logo</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
