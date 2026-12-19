@php use App\Domains\Fees\Fees; use App\Domains\Fees\Models\FeePayment; @endphp
<x-layouts.print :title="__('Payments · :day', ['day' => $dayLabel])" :subtitle="collect([__('Total: :total', ['total' => Fees::money($total)])])->merge($byMethod->map(fn ($sum, $method) => FeePayment::methodLabel($method).': '.number_format($sum)))->join(' · ')" :back="route('school.fees.payments', ['day' => $day])">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="px-2 py-1.5 text-left">{{ __('Receipt') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Paid by') }}</th>
                <th class="px-2 py-1.5 text-right">{{ __('Amount') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Received by') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payments as $payment)
                <tr class="align-top {{ $payment->isVoid() ? 'line-through text-slate-500' : '' }}">
                    <td class="px-2 py-1.5 tabular-nums">{{ $payment->receipt() }}@if ($payment->isVoid()) ({{ __('Cancelled') }})@endif</td>
                    <td class="px-2 py-1.5">{{ $payment->student->fullName() }} · {{ $payment->student->admission_number }}</td>
                    <td class="px-2 py-1.5">{{ FeePayment::methodLabel($payment->method) }}@if ($payment->reference) · {{ $payment->reference }}@endif</td>
                    <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($payment->amount_birr) }}</td>
                    <td class="px-2 py-1.5">{{ $payment->recordedBy?->user?->name }}</td>
                </tr>
            @endforeach
            <tr class="font-semibold">
                <td class="px-2 py-1.5" colspan="3">{{ __('Total (Birr)') }}</td>
                <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($total) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <div class="mt-12 grid grid-cols-2 gap-10 text-xs text-slate-600">
        <p class="border-t border-slate-500 pt-1">{{ __('Counted by') }}</p>
        <p class="border-t border-slate-500 pt-1">{{ __('Checked by') }}</p>
    </div>
</x-layouts.print>
