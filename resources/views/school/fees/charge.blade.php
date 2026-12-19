@php use App\Domains\Fees\Fees; @endphp
<x-layouts.app :title="$charge->name" :subtitle="collect([$charge->academicYear->name, $charge->audience(), Fees::money($charge->amount_birr), __('Due :date', ['date' => $charge->due_on->translatedFormat('M j, Y')])])->join(' · ')">
    <p class="mb-4 text-sm"><a href="{{ route('school.fees.index', ['year' => $charge->academic_year_id]) }}" class="text-indigo-700 hover:underline">← {{ __('School fees') }}</a></p>
    @error('charge') <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</div> @enderror

    @php
        $due = $bills->sum(fn ($b) => $b->due());
        $paid = $bills->sum('paid_birr');
        $paidCount = $bills->filter(fn ($b) => $b->paid_birr >= $b->due())->count();
    @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @include('school.fees._stat', ['label' => __('To collect'), 'value' => Fees::money($due), 'hint' => trans_choice('{0} No students|{1} :count student|[2,*] :count students', $bills->count())])
        @include('school.fees._stat', ['label' => __('Paid'), 'value' => Fees::money($paid), 'hint' => __(':count of :total students have paid in full', ['count' => $paidCount, 'total' => $bills->count()])])
        @include('school.fees._stat', ['label' => __('Still owed'), 'value' => Fees::money($due - $paid)])
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($missing > 0)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    <span>{{ trans_choice('{1} :count student joined after this fee was made and has no bill yet.|[2,*] :count students joined after this fee was made and have no bill yet.', $missing) }}</span>
                    <form method="POST" action="{{ route('school.fees.charges.bill-new', $charge) }}">
                        @csrf
                        <x-button size="sm">{{ __('Bill them') }}</x-button>
                    </form>
                </div>
            @endif
            <x-table :headers="[__('Student'), __('Class'), __('Owes'), __('Paid'), __('State')]">
                @forelse ($bills as $bill)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('school.fees.students.show', $bill->student) }}" class="font-medium text-indigo-700 hover:underline">{{ $bill->student->fullName() }}</a><span class="block text-xs text-slate-500">{{ $bill->student->admission_number }}</span></td>
                        <td class="px-4 py-2 text-slate-600">{{ $bill->student->activeEnrollment?->section?->label() ?? '—' }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ Fees::money($bill->due()) }}@if ($bill->discount_birr > 0)<span class="block text-xs text-slate-500">{{ __(':amount off: :reason', ['amount' => number_format($bill->discount_birr), 'reason' => $bill->discount_reason]) }}</span>@endif</td>
                        <td class="px-4 py-2 tabular-nums">{{ Fees::money($bill->paid_birr) }}</td>
                        <td class="px-4 py-2">@include('school.fees._status')</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('No students have this fee.') }}</td></tr>
                @endforelse
            </x-table>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Change this fee')">
                <form method="POST" action="{{ route('school.fees.charges.update', $charge) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-field :label="__('Name')" name="name" maxlength="100" required :value="$charge->name" />
                    <x-field :label="__('Due date')" name="due_on" type="date" required :value="$charge->due_on->toDateString()" />
                    <p class="text-xs text-slate-500">{{ __('To charge one student less, open their account and give a discount.') }}</p>
                    <x-button variant="secondary">{{ __('Save') }}</x-button>
                </form>
            </x-panel>
            <form method="POST" action="{{ route('school.fees.charges.destroy', $charge) }}" data-confirm="{{ __('Delete :name and every bill for it?', ['name' => $charge->name]) }}">
                @csrf
                @method('DELETE')
                <x-button variant="danger" size="sm">{{ __('Delete this fee') }}</x-button>
                <p class="mt-1 text-xs text-slate-500">{{ __('Only while no family has paid towards it.') }}</p>
            </form>
        </div>
    </div>
</x-layouts.app>
