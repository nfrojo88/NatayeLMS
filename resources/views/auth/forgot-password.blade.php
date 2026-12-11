<x-layouts.guest title="Reset your password">
    <p class="mb-4 text-sm text-slate-600">Enter your email and we'll send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" required autofocus />
        <div class="flex items-center justify-between">
            <a href="{{ route('login') }}" class="text-sm text-indigo-700 hover:underline">Back to sign in</a>
            <x-button>Send reset link</x-button>
        </div>
    </form>
</x-layouts.guest>
