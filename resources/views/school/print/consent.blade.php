<x-layouts.print
    :title="$consent->title"
    :subtitle="$consent->event_date->translatedFormat('l, M j, Y').' · '.$consent->sections->map->label()->join(', ')"
    :back="route('school.consent.show', $consent)">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="w-8 px-2 py-1.5 text-left">#</th>
                <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Class') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Answer') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Health') }}</th>
                <th class="w-16 px-2 py-1.5 text-left">{{ __('On the day') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $student)
                @php($r = $responses->get($student->id))
                @php($h = $health->get($student->id))
                <tr>
                    <td class="px-2 py-1.5 tabular-nums">{{ $loop->iteration }}</td>
                    <td class="px-2 py-1.5 font-medium">{{ $student->fullName() }}</td>
                    <td class="px-2 py-1.5">{{ $student->activeEnrollment?->section->label() }}</td>
                    <td class="px-2 py-1.5 font-semibold">{{ $r === null ? __('No answer') : ($r->agreed ? __('Yes') : __('No')) }}</td>
                    <td class="px-2 py-1.5">{{ $h ? collect([$h->allergies, $h->conditions])->filter()->join(' · ') : '' }}</td>
                    <td class="px-2 py-1.5 border-b border-slate-300"></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="mt-3 text-xs text-slate-500">{{ __('Only students marked Yes may go. Take this list on the day and tick each student present.') }}</p>
</x-layouts.print>
