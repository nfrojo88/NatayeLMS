{{-- A bill's state. Needs $bill (with paid_birr and charge) and $today. --}}
@if ($bill->due() === 0)
    <x-badge color="slate">{{ __('Nothing to pay') }}</x-badge>
@elseif ($bill->paid_birr >= $bill->due())
    <x-badge color="green">{{ __('Paid') }}</x-badge>
@elseif ($bill->charge->due_on->toDateString() < $today)
    <x-badge color="red">{{ $bill->paid_birr > 0 ? __('Overdue · part paid') : __('Overdue') }}</x-badge>
@elseif ($bill->paid_birr > 0)
    <x-badge color="amber">{{ __('Part paid') }}</x-badge>
@else
    <x-badge color="indigo">{{ __('Not yet paid') }}</x-badge>
@endif
