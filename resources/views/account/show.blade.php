<x-layouts.app :title="__('My account')">
    <div class="grid max-w-4xl gap-6">
        <x-panel :title="__('Profile')">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf @method('PUT')
                <x-field :label="__('Full name')" name="name" :value="$user->name" required />
                <x-field :label="__('Phone')" name="phone" :value="$user->phone" />
                <p class="text-sm text-slate-600 sm:col-span-2">{{ __('Email (your sign-in name): :email. Ask your school to change it.', ['email' => $user->email]) }}</p>
                @foreach ($errors->updateProfileInformation->all() as $error)
                    <p class="text-sm text-red-600 sm:col-span-2">{{ $error }}</p>
                @endforeach
                <div class="sm:col-span-2"><x-button>{{ __('Save profile') }}</x-button></div>
            </form>
        </x-panel>

        <x-panel :title="__('Password')">
            <form method="POST" action="{{ route('user-password.update') }}" class="grid gap-4 sm:grid-cols-3">
                @csrf @method('PUT')
                <x-field :label="__('Current password')" name="current_password" type="password" autocomplete="current-password" required />
                <x-field :label="__('New password')" name="password" type="password" autocomplete="new-password" required />
                <x-field :label="__('Repeat new password')" name="password_confirmation" type="password" autocomplete="new-password" required />
                @foreach ($errors->updatePassword->all() as $error)
                    <p class="text-sm text-red-600 sm:col-span-3">{{ $error }}</p>
                @endforeach
                <div class="sm:col-span-3"><x-button>{{ __('Change password') }}</x-button></div>
            </form>
        </x-panel>

        <x-panel :title="__('Two-step sign-in')">
            @if ($twoFactorOn)
                <p class="mb-4 text-sm"><x-badge color="green">{{ __('On') }}</x-badge> {{ __('After your password, you also enter a code from your authenticator app.') }}</p>

                @if ($showRecoveryCodes)
                    <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm">
                        <p class="mb-2 font-medium">{{ __('Recovery codes') }}</p>
                        <p class="mb-3 text-slate-700">{{ __('Write these down and keep them somewhere safe. Each one signs you in once if you lose your phone. They are shown only now.') }}</p>
                        <ul class="grid grid-cols-2 gap-1 font-mono">
                            @foreach ($user->recoveryCodes() as $code)
                                <li>{{ $code }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! $passwordConfirmed)
                    <a href="{{ route('account.confirm') }}" class="inline-block rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Confirm your password to change this') }}</a>
                @else
                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('New recovery codes') }}</button>
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}" onsubmit="return confirm(@js(__('Turn off two-step sign-in?')))">
                        @csrf @method('DELETE')
                        <button class="rounded-md border border-red-300 bg-white px-4 py-2 text-sm text-red-700 hover:bg-red-50">{{ __('Turn off') }}</button>
                    </form>
                </div>
                @endif
            @elseif ($twoFactorPending)
                <ol class="mb-4 list-inside list-decimal space-y-1 text-sm text-slate-700">
                    <li>{{ __('Install an authenticator app on your phone, for example Google Authenticator or Microsoft Authenticator.') }}</li>
                    <li>{{ __('In the app, scan this code, or type the setup key.') }}</li>
                    <li>{{ __('Enter the 6-digit code the app shows.') }}</li>
                </ol>
                <div class="mb-4 flex flex-wrap items-center gap-6">
                    <div class="rounded-md border border-slate-200 bg-white p-2">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <p class="text-sm">{{ __('Setup key') }}<br><span class="font-mono">{{ decrypt($user->two_factor_secret) }}</span></p>
                </div>
                @if ($passwordConfirmed)
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <x-field :label="__('Code')" name="code" inputmode="numeric" autocomplete="one-time-code" required />
                        <x-button>{{ __('Turn on') }}</x-button>
                    </form>
                @else
                    <a href="{{ route('account.confirm') }}" class="inline-block rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Confirm your password to change this') }}</a>
                @endif
                @foreach ($errors->confirmTwoFactorAuthentication->all() as $error)
                    <p class="mt-2 text-sm text-red-600">{{ $error }}</p>
                @endforeach
            @else
                <p class="mb-4 text-sm text-slate-700">{{ __('Protect your account with a code from your phone in addition to your password. Recommended for staff.') }}</p>
                @if ($passwordConfirmed)
                    <form method="POST" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <x-button>{{ __('Set up two-step sign-in') }}</x-button>
                    </form>
                @else
                    <a href="{{ route('account.confirm') }}" class="inline-block rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Set up two-step sign-in') }}</a>
                @endif
            @endif
        </x-panel>

        <x-panel :title="__('Where you are signed in')">
            @if ($sessions !== [])
                <ul class="mb-4 divide-y divide-slate-200 text-sm">
                    @foreach ($sessions as $session)
                        <li class="flex flex-wrap justify-between gap-2 py-2">
                            <span>{{ $session['agent'] }} · {{ $session['ip'] }}</span>
                            <span class="text-slate-500">{{ $session['current'] ? __('This device') : __('Last active :time', ['time' => $session['last_active']->diffForHumans()]) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('account.logout-other-devices') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <x-field :label="__('Password')" name="password" type="password" autocomplete="current-password" required />
                <x-button>{{ __('Sign out other devices') }}</x-button>
            </form>

            @if ($tokens->isNotEmpty())
                <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Mobile app') }}</h3>
                <ul class="divide-y divide-slate-200 text-sm">
                    @foreach ($tokens as $token)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>{{ $token->name }} · {{ $token->last_used_at ? __('Last used :time', ['time' => $token->last_used_at->diffForHumans()]) : __('Never used') }}</span>
                            <form method="POST" action="{{ route('account.tokens.destroy', $token->id) }}">
                                @csrf @method('DELETE')
                                <button class="text-red-700 hover:underline">{{ __('Sign out') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
