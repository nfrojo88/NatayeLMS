<x-layouts.app :title="__('Subscribe to Nataye Academy')" :subtitle="__('Every course, video and practice question for the Grade 6, Grade 8 and Grade 12 exams.')">
    @php($plans = $studentPlans->concat($schoolPlans))
    @if ($subscription)
        <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
            {{ $subscription->audience === \App\Domains\Academy\Enums\Audience::School
                ? __('Your school subscribes to Nataye Academy until :date.', ['date' => $subscription->ends_on->translatedFormat('M j, Y')])
                : __('Nataye Academy is open until :date.', ['date' => $subscription->ends_on->translatedFormat('M j, Y')]) }}
            @if ($canBuy || $forSchool) {{ __('You can renew early: the new time starts when this one ends.') }} @endif
        </div>
    @endif

    @if (! $canBuy && ! $forSchool)
        <x-empty-state icon="trophy" :title="__('Ask your school')">{{ __('Staff get Nataye Academy when the school subscribes. The school admin can subscribe from this page.') }}</x-empty-state>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section>
                    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Plans') }}</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @forelse ($plans as $plan)
                            <div class="card p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900">{{ $plan->name }}</span>
                                    <x-badge :color="$plan->audience === \App\Domains\Academy\Enums\Audience::School ? 'indigo' : 'slate'">{{ $plan->audience->label() }}</x-badge>
                                </div>
                                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $plan->priceLabel() }}</p>
                                <p class="text-sm text-slate-500">{{ $plan->lengthLabel() }}@if ($plan->description) · {{ $plan->description }}@endif</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('Nataye has not set prices yet.') }}</p>
                        @endforelse
                    </div>
                </section>

                <x-panel :title="__('How to pay')">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        <li>
                            {{ __('Pay the price of the plan you want.') }}
                            @if ($payment['telebirr']) <span class="block">{{ __('Telebirr: :number', ['number' => $payment['telebirr']]) }}</span> @endif
                            @if ($payment['bank']) <span class="block">{{ __('Bank: :account', ['account' => $payment['bank']]) }}</span> @endif
                            @if ($payment['phone']) <span class="block">{{ __('Questions: call :phone', ['phone' => $payment['phone']]) }}</span> @endif
                        </li>
                        <li>{{ __('Send the request on this page with your phone number and the payment reference (the transaction number).') }}</li>
                        <li>{{ __('Nataye checks the payment and opens the academy, usually within one working day. You get a notification.') }}</li>
                    </ol>
                    @if ($canBuy)
                        <p class="mt-3 text-sm text-slate-600">{{ __('Bought an access code card? Enter it on the right instead: it works straight away.') }}</p>
                    @endif
                </x-panel>

                @if ($requests->isNotEmpty())
                    <section>
                        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Your requests') }}</h2>
                        @foreach ($requests as $req)
                            <article class="card mb-2 p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium text-slate-900">{{ $req->plan->name }}@if ($req->user) · {{ $req->user->name }}@endif</span>
                                    <x-badge :color="$req->status->color()">{{ $req->status->label() }}</x-badge>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $currentSchool->local($req->created_at, 'M j, Y') }}@if ($req->payment_reference) · {{ __('Payment :ref', ['ref' => $req->payment_reference]) }}@endif</p>
                                @if ($req->decision_note)
                                    <p class="mt-1 text-slate-600">“{{ $req->decision_note }}”</p>
                                @endif
                            </article>
                        @endforeach
                    </section>
                @endif
            </div>

            <div class="space-y-6">
                @if ($canBuy)
                    <x-panel :title="__('Enter an access code')">
                        <form method="POST" action="{{ route('academy.redeem') }}" class="space-y-4">
                            @csrf
                            @include('academy._child')
                            <x-field :label="__('Code')" name="code" required maxlength="30" placeholder="NAT-XXXX-XXXX" autocomplete="off" />
                            <x-button>{{ __('Use code') }}</x-button>
                        </form>
                    </x-panel>
                @endif

                @if ($plans->isNotEmpty())
                    <x-panel :title="__('I have paid')">
                        <form method="POST" action="{{ route('academy.requests.store') }}" class="space-y-4">
                            @csrf
                            <x-select :label="__('Plan')" name="academy_plan_id" required>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected((int) old('academy_plan_id') === $plan->id)>{{ $plan->name }} · {{ $plan->priceLabel() }}</option>
                                @endforeach
                            </x-select>
                            @if ($canBuy) @include('academy._child', ['hint' => __('For student plans.')]) @endif
                            <x-field :label="__('Phone number')" name="phone" type="tel" required maxlength="30" :value="old('phone')" />
                            <x-field :label="__('Payment reference (optional)')" name="payment_reference" maxlength="60" :value="old('payment_reference')" :hint="__('The Telebirr or bank transaction number.')" />
                            <x-textarea :label="__('Note (optional)')" name="note" rows="2" maxlength="300" />
                            <x-button>{{ __('Send request') }}</x-button>
                        </form>
                    </x-panel>
                @endif
            </div>
        </div>
    @endif
</x-layouts.app>
