<x-layouts.app :title="__('School settings')">
    <form method="POST" action="{{ route('school.settings.update') }}" class="max-w-2xl space-y-6 card p-6">
        @csrf @method('PUT')
        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="mb-2 font-semibold">{{ __('Profile') }}</legend>
            <x-field :label="__('School name')" name="name" :value="$school->name" required class="sm:col-span-2" />
            <x-field :label="__('Email')" name="email" type="email" :value="$school->email" />
            <x-field :label="__('Phone')" name="phone" :value="$school->phone" />
            <x-field :label="__('Website')" name="website" type="url" :value="$school->website" />
            <x-field :label="__('Address')" name="address" :value="$school->address" />
            <x-field :label="__('City')" name="city" :value="$school->city" />
            <x-field :label="__('Country')" name="country" :value="$school->country" />
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('Time zone') }}</span>
                <select name="timezone" required class="input w-full text-sm">
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $school->timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('Default language') }}</span>
                <select name="settings[default_locale]" required class="input w-full text-sm">
                    @foreach (\App\Domains\Localization\Locales::SUPPORTED as $code => $name)
                        <option value="{{ $code }}" @selected(old('settings.default_locale', $school->setting('default_locale')) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                <span class="mt-1 block text-xs text-slate-500">{{ __('Used for members who have not chosen a language themselves.') }}</span>
            </label>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="mb-2 font-semibold">{{ __('Features') }}</legend>
            <input type="hidden" name="settings[campuses_enabled]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[campuses_enabled]" value="1" @checked(old('settings.campuses_enabled', $school->setting('campuses_enabled'))) class="rounded border-slate-300">
                {{ __('This school has more than one campus') }}
            </label>
            <p class="ml-6 text-xs"><a href="{{ route('school.campuses.index') }}" class="text-indigo-700 hover:underline">{{ __('Manage campuses') }}</a></p>
            <input type="hidden" name="settings[allow_late_submissions]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[allow_late_submissions]" value="1" @checked(old('settings.allow_late_submissions', $school->setting('allow_late_submissions'))) class="rounded border-slate-300">
                {{ __('Accept late assignment submissions') }}
            </label>
            <input type="hidden" name="settings[messaging_enabled]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[messaging_enabled]" value="1" @checked(old('settings.messaging_enabled', $school->setting('messaging_enabled'))) class="rounded border-slate-300">
                {{ __('Let teachers and parents send each other messages') }}
            </label>
            <p class="ml-6 text-xs text-slate-500">{{ __('Students cannot send or receive messages. School admins can read a conversation once a message in it is reported.') }}</p>
            <input type="hidden" name="settings[require_two_factor_staff]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[require_two_factor_staff]" value="1" @checked(old('settings.require_two_factor_staff', $school->setting('require_two_factor_staff'))) class="rounded border-slate-300">
                {{ __('Staff must use two-step sign-in') }}
            </label>
            <p class="ml-6 text-xs text-slate-500">{{ __('Staff without it are sent to their account page to set it up before they can continue. Turn it on for yourself first.') }}</p>
            <input type="hidden" name="settings[report_card_rank]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[report_card_rank]" value="1" @checked(old('settings.report_card_rank', $school->setting('report_card_rank'))) class="rounded border-slate-300">
                {{ __('Show each student\'s rank in class on report cards') }}
            </label>
            <p class="ml-6 text-xs text-slate-500">{{ __('Ranked by the average of published results in the section; equal averages share a rank. Each family sees only their own child\'s rank.') }}</p>
            <input type="hidden" name="settings[weekly_summary]" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="settings[weekly_summary]" value="1" @checked(old('settings.weekly_summary', $school->setting('weekly_summary'))) class="rounded border-slate-300">
                {{ __('Send families a weekly summary of each child\'s week') }}
            </label>
            <div class="ml-6 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <label for="weekly_summary_day">{{ __('Sent from 16:00 on') }}</label>
                <select id="weekly_summary_day" name="settings[weekly_summary_day]" class="input w-auto py-1 text-sm">
                    @foreach ([1 => __('Monday'), 2 => __('Tuesday'), 3 => __('Wednesday'), 4 => __('Thursday'), 5 => __('Friday'), 6 => __('Saturday'), 7 => __('Sunday')] as $day => $name)
                        <option value="{{ $day }}" @selected((int) old('settings.weekly_summary_day', $school->setting('weekly_summary_day')) === $day)>{{ $name }}</option>
                    @endforeach
                </select>
                <span>{{ __('Attendance, new marks, homework and next week\'s tests. Parents can turn the email off in their notification settings.') }}</span>
            </div>
            <div class="max-w-xs pt-2">
                <x-field :label="__('Pass mark for promotion (%)')" name="settings[pass_mark]" type="number" min="0" max="100" step="1"
                    :value="old('settings.pass_mark', $school->setting('pass_mark'))" :hint="__('Year-end results suggest promotion when the yearly average reaches this mark. Staff decide.')" />
                @error('settings.pass_mark')<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
            </div>
        </fieldset>

        <x-button>{{ __('Save settings') }}</x-button>
    </form>

    <section class="mt-6 max-w-2xl card p-6">
        <h2 class="mb-4 font-semibold">{{ __('Logo') }}</h2>
        <div class="flex flex-wrap items-start gap-6">
            @if ($school->logo_path)
                <img src="{{ route('school.logo', ['v' => $school->updated_at?->timestamp]) }}" alt="School logo" class="h-20 w-20 rounded border border-slate-200 object-contain">
            @endif
            <div class="space-y-3">
                <form method="POST" action="{{ route('school.logo.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-field :label="__('Logo')" name="logo" type="file" accept="image/jpeg,image/png,image/webp" required />
                    <p class="text-xs text-slate-500">{{ __('Shown in the header and on report cards. PNG with a transparent background works best.') }}</p>
                    <x-button>{{ __('Upload logo') }}</x-button>
                </form>
                @if ($school->logo_path)
                    <form method="POST" action="{{ route('school.logo.destroy') }}">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-700 hover:underline">{{ __('Remove logo') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
