@php use App\Domains\Fees\Fees; use App\Domains\Fees\Models\FeePayment; @endphp
<x-layouts.app :title="__('Fees · :name', ['name' => $student->fullName()])" :subtitle="collect([$student->admission_number, $student->activeEnrollment?->section?->label()])->filter()->join(' · ')">
    <p class="mb-4 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('school.fees.index') }}" class="text-indigo-700 hover:underline">← {{ __('School fees') }}</a>
        @can('students.view')
            <a href="{{ route('school.students.show', $student) }}" class="text-indigo-700 hover:underline">{{ __('Student record') }}</a>
        @endcan
    </p>

    @if (session('receipt'))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-900">
            <span>{{ __('Give the family their receipt.') }}</span>
            <x-button size="sm" :href="route('school.fees.receipts.show', session('receipt'))">{{ __('Print receipt') }}</x-button>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @include('school.fees._stat', ['label' => __('Billed'), 'value' => Fees::money($account['due'])])
        @include('school.fees._stat', ['label' => __('Paid'), 'value' => Fees::money($account['paid'])])
        @include('school.fees._stat', ['label' => $account['balance'] < 0 ? __('In credit') : __('Still owed'), 'value' => Fees::money(abs($account['balance'])), 'hint' => $account['overdue'] > 0 ? __(':amount of it is overdue', ['amount' => Fees::money($account['overdue'])]) : null])
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @include('school.fees._account', ['staff' => true])

            <x-panel :title="__('Payments')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($account['payments'] as $payment)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-2 {{ $payment->isVoid() ? 'opacity-60' : '' }}">
                            <div>
                                <p class="font-medium {{ $payment->isVoid() ? 'line-through' : '' }}">{{ Fees::money($payment->amount_birr) }} · {{ FeePayment::methodLabel($payment->method) }}@if ($payment->reference) · <span class="tabular-nums">{{ $payment->reference }}</span>@endif</p>
                                <p class="text-xs text-slate-500">{{ collect([$payment->receipt(), $payment->paid_on->translatedFormat('M j, Y'), $payment->recordedBy?->user?->name, $payment->note])->filter()->join(' · ') }}</p>
                                @if ($payment->isVoid())
                                    <p class="text-xs text-red-700">{{ __('Cancelled by :name: :reason', ['name' => $payment->voidedBy?->user?->name ?? '—', 'reason' => $payment->void_reason]) }}</p>
                                @endif
                            </div>
                            @unless ($payment->isVoid())
                                <div class="flex items-center gap-3 text-xs">
                                    <a href="{{ route('school.fees.receipts.show', $payment) }}" class="text-indigo-700 hover:underline">{{ __('Receipt') }}</a>
                                    <details>
                                        <summary class="cursor-pointer text-red-700">{{ __('Cancel') }}</summary>
                                        <form method="POST" action="{{ route('school.fees.receipts.void', $payment) }}" class="mt-2 w-56 space-y-2">
                                            @csrf
                                            <x-field :label="__('Why?')" name="void_reason" maxlength="200" required :hint="__('For example: wrong amount, entered twice.')" />
                                            <x-button size="sm" variant="danger">{{ __('Cancel receipt') }}</x-button>
                                        </form>
                                    </details>
                                </div>
                            @endunless
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No payments yet.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>

        <x-panel :title="__('Record a payment')">
            <form method="POST" action="{{ route('school.fees.payments.store', $student) }}" class="space-y-4">
                @csrf
                <x-field :label="__('Amount (Birr)')" name="amount_birr" type="number" min="1" max="{{ Fees::MAX_AMOUNT }}" required :value="old('amount_birr', max(0, $account['balance']) ?: null)" />
                <x-select :label="__('Paid by')" name="method" required>
                    @foreach (FeePayment::METHODS as $method)
                        <option value="{{ $method }}" @selected(old('method', 'cash') === $method)>{{ FeePayment::methodLabel($method) }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Transaction or cheque number')" name="reference" maxlength="100" :value="old('reference')" :hint="__('Needed for bank, Telebirr and cheque payments.')" />
                <x-field :label="__('Date paid')" name="paid_on" type="date" required max="{{ $today }}" :value="old('paid_on', $today)" />
                <x-field :label="__('Note (optional)')" name="note" maxlength="200" :value="old('note')" />
                <x-button>{{ __('Record and give receipt') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
