<x-layouts.guest :title="__('Reset your password')">
    <p class="mb-4 text-sm text-slate-600">{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-field :label="__('Email')" name="email" type="email" required autofocus />
        <div class="flex items-center justify-between">
            <a href="{{ route('login') }}" class="text-sm text-indigo-700 hover:underline">{{ __('Back to sign in') }}</a>
            <x-button>{{ __('Send reset link') }}</x-button>
        </div>
    </form>
</x-layouts.guest>
