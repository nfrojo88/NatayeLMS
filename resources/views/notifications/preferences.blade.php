<x-layouts.app :title="__('Email settings')">
    <p class="mb-4 text-sm"><a href="{{ route('notifications.index') }}" class="text-indigo-700 hover:underline">← {{ __('Notifications') }}</a></p>

    <x-panel class="max-w-2xl">
        <p class="mb-4 text-sm text-slate-600">{{ __('Notifications always appear in Nataye LMS. Choose which ones are also sent to your email for :school.', ['school' => $currentSchool->name]) }}</p>
        <form method="POST" action="{{ route('notifications.preferences.update') }}" class="space-y-3">
            @csrf @method('PUT')
            @foreach ($kinds as $kind => $label)
                <label class="flex items-center gap-3 text-sm">
                    <input type="hidden" name="email[{{ $kind }}]" value="0">
                    <input type="checkbox" name="email[{{ $kind }}]" value="1" @checked($membership->wantsEmail($kind))>
                    {{ __($label) }}
                </label>
            @endforeach
            <div class="pt-2"><x-button>{{ __('Save') }}</x-button></div>
        </form>
    </x-panel>
</x-layouts.app>
