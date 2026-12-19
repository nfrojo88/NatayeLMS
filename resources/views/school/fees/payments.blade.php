@php use App\Domains\Fees\Fees; use App\Domains\Fees\Models\FeePayment; @endphp
<x-layouts.app :title="__('Payments · :day', ['day' => $dayLabel])" :subtitle="trans_choice('{0} No payments this day.|{1} :count payment, :total in all.|[2,*] :count payments, :total in all.', $payments->whereNull('voided_at')->count(), ['total' => Fees::money($total)])">
    <p class="mb-4 text-sm"><a href="{{ route('school.fees.index') }}" class="text-indigo-700 hover:underline">← {{ __('School fees') }}</a></p>
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex items-end gap-2">
            <x-field :label="__('Day')" name="day" type="date" :value="$day" />
            <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
        </form>
        <x-button variant="secondary" size="sm" :href="route('school.fees.payments', ['day' => $day, 'print' => 1])">{{ __('Print the day\'s list') }}</x-button>
    </div>

    @if ($byMethod->isNotEmpty())
        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($byMethod as $method => $sum)
                @include('school.fees._stat', ['label' => FeePayment::methodLabel($method), 'value' => Fees::money($sum)])
            @endforeach
        </div>
    @endif

    <x-table :headers="[__('Receipt'), __('Student'), __('Amount'), __('Paid by'), __('Received by')]">
        @forelse ($payments as $payment)
            <tr class="{{ $payment->isVoid() ? 'opacity-60' : '' }}">
                <td class="px-4 py-2 tabular-nums"><a href="{{ route('school.fees.receipts.show', $payment) }}" class="text-indigo-700 hover:underline">{{ $payment->receipt() }}</a>@if ($payment->isVoid()) <x-badge color="red">{{ __('Cancelled') }}</x-badge>@endif</td>
                <td class="px-4 py-2"><a href="{{ route('school.fees.students.show', $payment->student) }}" class="hover:underline">{{ $payment->student->fullName() }}</a><span class="block text-xs text-slate-500">{{ $payment->student->activeEnrollment?->section?->label() }}</span></td>
                <td class="px-4 py-2 font-semibold tabular-nums {{ $payment->isVoid() ? 'line-through' : '' }}">{{ Fees::money($payment->amount_birr) }}</td>
                <td class="px-4 py-2 text-slate-600">{{ FeePayment::methodLabel($payment->method) }}@if ($payment->reference)<span class="block text-xs tabular-nums">{{ $payment->reference }}</span>@endif</td>
                <td class="px-4 py-2 text-slate-600">{{ $payment->recordedBy?->user?->name ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('No payments this day.') }}</td></tr>
        @endforelse
    </x-table>
</x-layouts.app>
