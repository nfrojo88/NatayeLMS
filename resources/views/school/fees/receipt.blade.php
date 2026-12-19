@php use App\Domains\Fees\Fees; use App\Domains\Fees\Models\FeePayment; @endphp
<x-layouts.print :title="__('Receipt :number', ['number' => $payment->receipt()])" :subtitle="__('School fees payment')" :back="$back">
    <div class="mx-auto max-w-xl">
        @if ($payment->isVoid())
            <p class="mb-4 rounded border-2 border-red-600 p-2 text-center text-lg font-bold uppercase text-red-700">{{ __('Cancelled') }}</p>
        @endif
        <table class="text-sm">
            <tbody>
                <tr><th class="w-1/3 bg-slate-50 px-3 py-2 text-left">{{ __('Received from') }}</th><td class="px-3 py-2">{{ __('The family of :name', ['name' => $payment->student->fullName()]) }}</td></tr>
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Student') }}</th><td class="px-3 py-2">{{ $payment->student->fullName() }} · {{ $payment->student->admission_number }}@if ($payment->student->activeEnrollment?->section) · {{ $payment->student->activeEnrollment->section->label() }}@endif</td></tr>
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Amount') }}</th><td class="px-3 py-2 text-lg font-bold tabular-nums">{{ Fees::money($payment->amount_birr) }}</td></tr>
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Paid by') }}</th><td class="px-3 py-2">{{ FeePayment::methodLabel($payment->method) }}@if ($payment->reference) · {{ $payment->reference }}@endif</td></tr>
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Date paid') }}</th><td class="px-3 py-2">{{ $payment->paid_on->translatedFormat('M j, Y') }}</td></tr>
                @if ($payment->note)
                    <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Note') }}</th><td class="px-3 py-2">{{ $payment->note }}</td></tr>
                @endif
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Still owed today') }}</th><td class="px-3 py-2 tabular-nums">{{ $balance > 0 ? Fees::money($balance) : __('Nothing') }}</td></tr>
                <tr><th class="bg-slate-50 px-3 py-2 text-left">{{ __('Received by') }}</th><td class="px-3 py-2">{{ $payment->recordedBy?->user?->name ?? '—' }}</td></tr>
            </tbody>
        </table>
        <div class="mt-12 grid grid-cols-2 gap-10 text-xs text-slate-600">
            <p class="border-t border-slate-500 pt-1">{{ __('Signature') }}</p>
            <p class="border-t border-slate-500 pt-1">{{ __('School stamp') }}</p>
        </div>
    </div>
</x-layouts.print>
