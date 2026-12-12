<x-layouts.guest :title="__('Accept your invitation')">
    <p class="mb-4 text-sm text-slate-600">
        {{ __('Welcome, :name. Choose a password for :email to activate your account.', ['name' => $user->name, 'email' => $user->email]) }}
    </p>
    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf
        <x-field :label="__('Password')" name="password" type="password" required autocomplete="new-password" />
        <x-field :label="__('Confirm password')" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-button class="w-full">{{ __('Activate account') }}</x-button>
    </form>
</x-layouts.guest>
