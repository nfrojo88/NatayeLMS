<x-layouts.guest title="Sign in">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" required autofocus autocomplete="username" />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Remember me
        </label>
        <div class="flex items-center justify-between">
            <a href="{{ route('password.request') }}" class="text-sm text-indigo-700 hover:underline">Forgot your password?</a>
            <x-button>Sign in</x-button>
        </div>
    </form>
</x-layouts.guest>
