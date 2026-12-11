<x-layouts.guest title="Accept your invitation">
    <p class="mb-4 text-sm text-slate-600">
        Welcome, {{ $user->name }}. Choose a password for <strong>{{ $user->email }}</strong> to activate your account.
    </p>
    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf
        <x-field label="Password" name="password" type="password" required autocomplete="new-password" />
        <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-button class="w-full">Activate account</x-button>
    </form>
</x-layouts.guest>
