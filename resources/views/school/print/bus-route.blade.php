<x-layouts.print
    :title="$route->name"
    :subtitle="collect([$route->vehicle, $route->driver_name ? __('Driver: :name', ['name' => $route->driver_name]) . ($route->driver_phone ? ' · ' . $route->driver_phone : '') : null, $route->assistant_name ? __('Assistant: :name', ['name' => $route->assistant_name]) . ($route->assistant_phone ? ' · ' . $route->assistant_phone : '') : null])->filter()->join(' · ')"
    :back="route('school.transport.show', $route)">
    <table class="text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="px-2 py-1.5 text-left">{{ __('Stop') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Student') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Class') }}</th>
                <th class="px-2 py-1.5 text-left">{{ __('Parent\'s phone') }}</th>
                <th class="w-12 px-2 py-1.5 text-left">{{ __('AM') }}</th>
                <th class="w-12 px-2 py-1.5 text-left">{{ __('PM') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($riders as $rider)
                <tr class="align-top">
                    <td class="px-2 py-1.5">{{ $rider->stop?->name ?? '—' }}@if ($rider->stop?->morning_time)<span class="block text-slate-500">{{ $rider->stop->morning_time }}@if ($rider->stop->afternoon_time) / {{ $rider->stop->afternoon_time }}@endif</span>@endif</td>
                    <td class="px-2 py-1.5 font-semibold">{{ $rider->student->fullName() }}<span class="block font-normal text-slate-500">{{ $rider->student->admission_number }}</span></td>
                    <td class="px-2 py-1.5">{{ $rider->student->activeEnrollment?->section?->label() }}</td>
                    <td class="px-2 py-1.5 tabular-nums">
                        @foreach ($rider->student->guardianLinks->sortByDesc('is_primary')->take(2) as $link)
                            <span class="block">{{ $link->guardian->full_name }} · {{ $link->guardian->phone }}</span>
                        @endforeach
                    </td>
                    <td class="px-2 py-1.5"></td>
                    <td class="px-2 py-1.5"></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-2 py-1.5 text-slate-500">{{ __('No students on this route yet.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.print>
