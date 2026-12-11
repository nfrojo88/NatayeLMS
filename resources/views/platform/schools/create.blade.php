<x-layouts.app title="Add a school">
    <form method="POST" action="{{ route('platform.schools.store') }}" class="max-w-2xl space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="mb-2 font-semibold">School</legend>
            <x-field label="Name" name="name" required class="sm:col-span-2" />
            <x-field label="Code" name="code" required maxlength="32" />
            <label class="block">
                <span class="mb-1 block text-sm font-medium text-slate-700">Time zone <span class="text-red-600">*</span></span>
                <select name="timezone" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', 'Africa/Addis_Ababa') === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </label>
            <x-field label="Email" name="email" type="email" />
            <x-field label="Phone" name="phone" />
            <x-field label="City" name="city" />
            <x-field label="Country" name="country" />
        </fieldset>
        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="mb-2 font-semibold">First School Admin</legend>
            <x-field label="Full name" name="admin_name" required />
            <x-field label="Email" name="admin_email" type="email" required />
        </fieldset>
        <x-button>Create school and send invitation</x-button>
    </form>
</x-layouts.app>
