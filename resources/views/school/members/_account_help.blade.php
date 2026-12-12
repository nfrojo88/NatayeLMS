{{-- Account help for one member (Decision #76). Needs $membership with its user loaded. --}}
@php($accountUser = $membership->user)
@php($refusal = \App\Domains\Access\Actions\HelpWithAccount::refusal($membership, auth()->user()))
<x-panel :title="__('Sign-in and account')">
    <dl class="mb-4 grid grid-cols-3 gap-2 text-sm">
        <dt class="text-slate-500">{{ __('Email') }}</dt>
        <dd class="col-span-2">{{ $accountUser->email }}</dd>
        <dt class="text-slate-500">{{ __('Account') }}</dt>
        <dd class="col-span-2">{{ $accountUser->hasAcceptedInvitation() ? __('Activated') : __('Invitation not accepted yet') }}</dd>
        <dt class="text-slate-500">{{ __('Two-step sign-in') }}</dt>
        <dd class="col-span-2">{{ $accountUser->two_factor_confirmed_at ? __('On') : __('Off') }}</dd>
    </dl>

    @error('account', 'default') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror

    @if ($refusal)
        <p class="text-sm text-slate-500">{{ $refusal }}</p>
    @else
        <form method="POST" action="{{ route('school.members.account.email', $membership) }}" class="mb-4 flex flex-wrap items-end gap-2">
            @csrf @method('PUT')
            <label class="block min-w-60 flex-1">
                <span class="mb-1 block text-sm font-medium text-slate-700">{{ __('Correct the sign-in email') }}</span>
                <input type="email" name="email" value="{{ old('email', $accountUser->email) }}" required maxlength="255"
                    class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </label>
            <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Change email') }}</button>
        </form>
        @error('email', 'account') <p class="-mt-2 mb-3 text-xs text-red-600">{{ $message }}</p> @enderror
        <p class="mb-4 text-xs text-slate-500">{{ __('The person is told at both addresses. If the invitation was not accepted yet, a new one goes to the corrected address and the old link stops working.') }}</p>

        <div class="flex flex-wrap gap-3">
            @unless ($accountUser->hasAcceptedInvitation())
                <form method="POST" action="{{ route('school.members.account.invitation', $membership) }}">
                    @csrf
                    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Send the invitation again') }}</button>
                </form>
            @endunless
            @if ($accountUser->two_factor_secret)
                <form method="POST" action="{{ route('school.members.account.two-factor', $membership) }}" onsubmit="return confirm(@js(__('Turn off two-step sign-in for :name? Do this only after checking it is really them asking.', ['name' => $accountUser->name])))">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 bg-white px-4 py-2 text-sm text-red-700 hover:bg-red-50">{{ __('Turn off two-step sign-in') }}</button>
                </form>
            @endif
        </div>
    @endif
</x-panel>
