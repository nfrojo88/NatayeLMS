<x-layouts.print
    :title="$club->name"
    :subtitle="collect([$club->meets, $club->leader?->user?->name ? __('Led by :name', ['name' => $club->leader->user->name]) : null])->filter()->join(' · ')"
    :back="route('school.clubs.show', $club)">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="w-8 px-2 py-1.5 text-left">#</th>
                <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Admission number') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Class') }}</th>
                <th class="w-1/4 px-2 py-1.5 text-left">{{ __('Present') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($members as $i => $member)
                <tr>
                    <td class="px-2 py-1.5 tabular-nums">{{ $i + 1 }}</td>
                    <td class="px-2 py-1.5 font-semibold">{{ $member->student->fullName() }}</td>
                    <td class="px-2 py-1.5 tabular-nums">{{ $member->student->admission_number }}</td>
                    <td class="px-2 py-1.5">{{ $member->student->activeEnrollment?->section?->label() }}</td>
                    <td class="px-2 py-1.5"></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-2 py-1.5 text-slate-500">{{ __('No members yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.print>
