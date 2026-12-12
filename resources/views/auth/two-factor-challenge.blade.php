<x-layouts.guest :title="__('Two-step sign-in')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4" id="code-form">
        @csrf
        <p class="text-sm text-slate-600">{{ __('Open your authenticator app and enter the 6-digit code for Nataye LMS.') }}</p>
        <x-field :label="__('Code')" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <x-button class="w-full">{{ __('Sign in') }}</x-button>
    </form>

    <details class="mt-6 text-sm">
        <summary class="cursor-pointer text-indigo-700 hover:underline">{{ __('Lost your phone? Use a recovery code') }}</summary>
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="mt-3 space-y-4">
            @csrf
            <x-field :label="__('Recovery code')" name="recovery_code" autocomplete="off" />
            <x-button class="w-full">{{ __('Sign in') }}</x-button>
        </form>
    </details>
</x-layouts.guest>
