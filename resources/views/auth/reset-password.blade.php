<x-layouts.guest :title="__('Choose a new password')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field :label="__('Email')" name="email" type="email" :value="$request->email" required />
        <x-field :label="__('New password')" name="password" type="password" required autocomplete="new-password" />
        <x-field :label="__('Confirm password')" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-button class="w-full">{{ __('Save password') }}</x-button>
    </form>
</x-layouts.guest>
