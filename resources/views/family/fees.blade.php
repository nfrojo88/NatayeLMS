@php use App\Domains\Fees\Fees; use App\Domains\Fees\Models\FeePayment; @endphp
<x-layouts.app :title="__('School fees · :name', ['name' => $student->first_name])" :subtitle="__('What the school has charged, what you have paid, and your receipts.')">
    <p class="mb-4 text-sm"><a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a></p>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @include('school.fees._stat', ['label' => $account['balance'] < 0 ? __('In credit') : __('Still to pay'), 'value' => Fees::money(abs($account['balance'])), 'hint' => $account['overdue'] > 0 ? __(':amount of it is overdue', ['amount' => Fees::money($account['overdue'])]) : null])
        @include('school.fees._stat', ['label' => __('Billed'), 'value' => Fees::money($account['due'])])
        @include('school.fees._stat', ['label' => __('Paid'), 'value' => Fees::money($account['paid'])])
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @include('school.fees._account')
        </div>
        <div class="space-y-6">
            @if ($instructions)
                <x-panel :title="__('How to pay')">
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $instructions }}</p>
                </x-panel>
            @endif
            <x-panel :title="__('Receipts')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($account['payments']->whereNull('voided_at') as $payment)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span>{{ Fees::money($payment->amount_birr) }}<span class="block text-xs text-slate-500">{{ $payment->paid_on->translatedFormat('M j, Y') }} · {{ FeePayment::methodLabel($payment->method) }}</span></span>
                            <a href="{{ route('family.fees.receipt', [$student, $payment]) }}" class="text-xs text-indigo-700 hover:underline">{{ $payment->receipt() }}</a>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No payments yet. When the school records a payment, its receipt appears here.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
