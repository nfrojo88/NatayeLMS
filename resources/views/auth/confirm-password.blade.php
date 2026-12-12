<x-layouts.guest :title="__('Confirm your password')">
    <p class="mb-4 text-sm text-slate-600">{{ __('For your security, enter your password again to continue.') }}</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-4">
        @csrf
        <x-field :label="__('Password')" name="password" type="password" autocomplete="current-password" required autofocus />
        <x-button class="w-full">{{ __('Confirm') }}</x-button>
    </form>
</x-layouts.guest>
