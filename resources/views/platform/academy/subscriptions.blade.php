<x-layouts.app :title="__('Subscriptions')" :subtitle="__('Nataye Academy plans, payment requests and who has access.')">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.codes.index') }}" class="font-medium text-indigo-700 hover:underline">{{ __('Access codes') }} →</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Payment requests') }} @if ($pending->isNotEmpty()) <x-badge color="amber">{{ $pending->count() }}</x-badge> @endif</h2>
                @forelse ($pending as $req)
                    <article class="card mb-3 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-900">{{ $req->plan->name }} · {{ $req->plan->priceLabel() }}</span>
                            <span class="text-xs text-slate-500">{{ $req->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-1 text-slate-700">
                            {{ $req->audience === \App\Domains\Academy\Enums\Audience::School ? __('For the whole school') : __('For :name', ['name' => $req->user?->name]) }}
                            · {{ $req->school->name }} · {{ __('Asked by :name', ['name' => $req->requestedBy->name]) }}
                        </p>
                        <p class="text-slate-600">{{ __('Phone: :phone', ['phone' => $req->phone]) }}@if ($req->payment_reference) · {{ __('Payment :ref', ['ref' => $req->payment_reference]) }}@endif</p>
                        @if ($req->note) <p class="mt-1 text-slate-600">“{{ $req->note }}”</p> @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('platform.academy.requests.activate', $req) }}" class="flex flex-wrap gap-2">
                                @csrf
                                <input name="decision_note" maxlength="300" placeholder="{{ __('Note (optional)') }}" aria-label="{{ __('Note (optional)') }}" class="input py-1 text-sm">
                                <x-button variant="success" size="sm">{{ __('Payment received: activate') }}</x-button>
                            </form>
                            <form method="POST" action="{{ route('platform.academy.requests.decline', $req) }}" class="flex flex-wrap gap-2" data-confirm="{{ __('Decline this request?') }}">
                                @csrf
                                <input name="decision_note" required maxlength="300" placeholder="{{ __('Reason') }}" aria-label="{{ __('Reason') }}" class="input py-1 text-sm">
                                <x-button variant="secondary" size="sm">{{ __('Decline') }}</x-button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No requests are waiting.') }}</p>
                @endforelse
            </section>

            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Current and coming subscriptions') }}</h2>
                <div class="overflow-x-auto card">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr><th class="px-4 py-2">{{ __('Who') }}</th><th class="px-4 py-2">{{ __('Plan') }}</th><th class="px-4 py-2">{{ __('Dates') }}</th><th class="px-4 py-2">{{ __('How') }}</th><th class="px-4 py-2"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($active as $sub)
                                <tr>
                                    <td class="px-4 py-2">{{ $sub->school?->name ?? $sub->user?->name }} <span class="block text-xs text-slate-500">{{ $sub->audience->label() }}</span></td>
                                    <td class="px-4 py-2">{{ $sub->plan?->name ?? '—' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $sub->starts_on->format('M j, Y') }} – {{ $sub->ends_on->format('M j, Y') }}@if ($sub->starts_on->toDateString() > $today) <x-badge color="amber">{{ __('Coming') }}</x-badge>@endif</td>
                                    <td class="px-4 py-2">{{ $sub->source === 'code' ? __('Access code') : __('By Nataye') }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('platform.academy.subscriptions.cancel', $sub) }}" data-confirm="{{ __('Cancel this subscription? Access stops at once.') }}">
                                            @csrf
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Cancel') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-3 text-slate-500">{{ __('No subscriptions yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Plans and prices') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($plans as $plan)
                        <details class="card p-4 text-sm">
                            <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $plan->name }}</span>
                                <span class="flex gap-2"><x-badge>{{ $plan->audience->label() }}</x-badge>@unless ($plan->is_active)<x-badge color="slate">{{ __('Hidden') }}</x-badge>@endunless</span>
                                <span class="w-full text-slate-600">{{ $plan->priceLabel() }} · {{ $plan->lengthLabel() }}</span>
                            </summary>
                            <form method="POST" action="{{ route('platform.academy.plans.update', $plan) }}" class="mt-3 space-y-3">
                                @csrf
                                @method('PUT')
                                @include('platform.academy.plan-fields', ['plan' => $plan])
                                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)> {{ __('Offered to schools and families') }}</label>
                                <x-button size="sm">{{ __('Save plan') }}</x-button>
                            </form>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Start a subscription')">
                <form method="POST" action="{{ route('platform.academy.subscriptions.store') }}" class="space-y-4">
                    @csrf
                    <x-select :label="__('Plan')" name="academy_plan_id" required>
                        @foreach ($plans->where('is_active', true) as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->audience->label() }})</option>
                        @endforeach
                    </x-select>
                    <x-select :label="__('School (for school plans)')" name="school_id" :placeholder="__('Choose…')">
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected((int) old('school_id') === $school->id)>{{ $school->name }}</option>
                        @endforeach
                    </x-select>
                    <x-field :label="__('Student’s email (for student plans)')" name="email" type="email" :value="old('email')" />
                    <x-field :label="__('Note (optional)')" name="note" maxlength="200" :hint="__('For example the payment reference.')" />
                    <x-button>{{ __('Start subscription') }}</x-button>
                </form>
            </x-panel>

            <x-panel :title="__('New plan')">
                <form method="POST" action="{{ route('platform.academy.plans.store') }}" class="space-y-4">
                    @csrf
                    @include('platform.academy.plan-fields', ['plan' => null])
                    <x-button>{{ __('Add plan') }}</x-button>
                </form>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
