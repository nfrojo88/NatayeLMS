<x-layouts.guest :title="__('Sign in')">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-field :label="__('Email')" name="email" type="email" required autofocus autocomplete="username" />
        <x-field :label="__('Password')" name="password" type="password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> {{ __('Remember me') }}
        </label>
        <div class="flex items-center justify-between">
            <a href="{{ route('password.request') }}" class="text-sm text-indigo-700 hover:underline">{{ __('Forgot your password?') }}</a>
            <x-button>{{ __('Sign in') }}</x-button>
        </div>
    </form>
</x-layouts.guest>
