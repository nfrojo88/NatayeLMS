<x-layouts.print
    :title="__('Visitor log')"
    :subtitle="\Carbon\CarbonImmutable::parse($date)->translatedFormat('l, M j, Y')"
    :back="route('school.visitors.index', ['date' => $date])">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="px-2 py-1.5 text-left">{{ __('In') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Out') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Visitor') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Reason for the visit') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Visiting') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Badge') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('ID') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($log as $visitor)
                <tr class="align-top">
                    <td class="px-2 py-1.5 tabular-nums">{{ $currentSchool->local($visitor->signed_in_at, 'H:i') }}</td>
                    <td class="px-2 py-1.5 tabular-nums">{{ $visitor->signed_out_at ? $currentSchool->local($visitor->signed_out_at, 'H:i') : '—' }}</td>
                    <td class="px-2 py-1.5 font-semibold">{{ $visitor->full_name }}<span class="block font-normal text-slate-500">{{ collect([$visitor->organisation, $visitor->phone])->filter()->join(' · ') }}</span></td>
                    <td class="px-2 py-1.5">{{ $visitor->purpose->label() }}@if ($visitor->note)<span class="block text-slate-500">{{ $visitor->note }}</span>@endif</td>
                    <td class="px-2 py-1.5">{{ $visitor->seeing() ?? '—' }}</td>
                    <td class="px-2 py-1.5">{{ $visitor->badge ?? '—' }}</td>
                    <td class="px-2 py-1.5">{{ $visitor->id_checked ? __('Yes') : __('No') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-2 py-1.5 text-slate-500">{{ __('No visitors on this day.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.print>
