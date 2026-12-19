{{-- Bills of a fee account. Needs $account, $today; $staff adds discount forms. --}}
@php use App\Domains\Fees\Fees; @endphp
<x-table :headers="[__('Fee'), __('Due'), __('Owes'), __('Paid'), __('State')]">
    @forelse ($account['bills'] as $bill)
        <tr class="align-top">
            <td class="px-4 py-2 font-medium text-slate-900">{{ $bill->charge->name }}<span class="block text-xs font-normal text-slate-500">{{ $bill->charge->academicYear->name }}</span></td>
            <td class="whitespace-nowrap px-4 py-2 text-slate-600">{{ $bill->charge->due_on->translatedFormat('M j, Y') }}</td>
            <td class="px-4 py-2 tabular-nums">
                <span class="whitespace-nowrap">{{ Fees::money($bill->due()) }}</span>
                @if ($bill->discount_birr > 0)
                    <span class="block text-xs text-slate-500">{{ __(':amount off: :reason', ['amount' => number_format($bill->discount_birr), 'reason' => $bill->discount_reason]) }}</span>
                @endif
                @if ($staff ?? false)
                    <details class="mt-1 text-xs">
                        <summary class="cursor-pointer text-indigo-700">{{ __('Discount') }}</summary>
                        <form method="POST" action="{{ route('school.fees.bills.discount', $bill) }}" class="mt-2 w-56 space-y-2">
                            @csrf
                            @method('PUT')
                            <x-field :label="__('Birr off')" name="discount_birr" type="number" min="0" max="{{ $bill->amount_birr }}" :value="$bill->discount_birr" required />
                            <x-field :label="__('Reason')" name="discount_reason" maxlength="150" :value="$bill->discount_reason" />
                            <x-button size="sm" variant="secondary">{{ __('Save') }}</x-button>
                        </form>
                    </details>
                @endif
            </td>
            <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ Fees::money($bill->paid_birr) }}</td>
            <td class="px-4 py-2">@include('school.fees._status')</td>
        </tr>
    @empty
        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('No fees yet.') }}</td></tr>
    @endforelse
</x-table>
