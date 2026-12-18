<x-layouts.print
    :title="__('Pickup list') . ' · ' . $section->label()"
    :subtitle="$section->academicYear->name"
    :back="route('school.academics.sections.show', $section)">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="w-1/4 px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Allowed to collect') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr class="align-top">
                    <td class="px-2 py-1.5 font-semibold">{{ $row['student']->fullName() }}<span class="block font-normal text-slate-500">{{ $row['student']->admission_number }}</span></td>
                    <td class="px-2 py-1.5">
                        @forelse ($row['guardians']->map(fn ($l) => [$l->guardian->full_name, $l->relationship, $l->guardian->phone, null])->concat($row['contacts']->map(fn ($c) => [$c->full_name, $c->relationship, $c->phone, $c->note])) as [$name, $rel, $phone, $note])
                            <span class="block">{{ $name }} ({{ $rel }}) · <span class="tabular-nums">{{ $phone }}</span>@if ($note) · {{ $note }}@endif</span>
                        @empty
                            <span class="text-red-700">{{ __('Nobody on the list: check with the office.') }}</span>
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="mt-3 text-xs text-slate-500">{{ __('Ask for identification if you do not know the person. Record every early departure in Nataye so the family is told.') }}</p>
</x-layouts.print>
