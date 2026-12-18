<x-layouts.print
    :title="__('Cover sheet')"
    :subtitle="$date->translatedFormat('l, M j, Y')"
    :back="route('school.cover.index')">
    <x-slot:toolbar>
        <form method="GET" class="flex items-center gap-2 text-sm">
            <label class="flex items-center gap-1">{{ __('Day') }} <input type="date" name="date" value="{{ $date->toDateString() }}" class="input py-1 text-sm"></label>
            <button class="btn btn-secondary btn-sm">{{ __('Show') }}</button>
        </form>
    </x-slot:toolbar>

    @if ($rows->isEmpty())
        <p class="text-sm text-slate-600">{{ __('No teacher is away on this day, or none of them has a class.') }}</p>
    @else
        <table class="text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th class="w-24 px-2 py-1.5 text-left">{{ __('Time') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Class') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Room') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Teacher away') }}</th>
                    <th class="px-2 py-1.5 text-left">{{ __('Cover teacher') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="px-2 py-1.5 tabular-nums">{{ $row['entry']->timeRange() }}</td>
                        <td class="px-2 py-1.5">{{ $row['entry']->subject->name }} · {{ $row['entry']->section->label() }}</td>
                        <td class="px-2 py-1.5">{{ $row['entry']->room }}</td>
                        <td class="px-2 py-1.5">{{ $row['absence']->membership->user->name }}</td>
                        <td class="px-2 py-1.5 font-semibold">
                            @if ($row['cover']?->coverTeacher?->user)
                                {{ $row['cover']->coverTeacher->user->name }}
                            @else
                                <span class="text-red-700">{{ __('Not covered') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-3 text-xs text-slate-500">{{ __('Cover teachers: follow the work the teacher left for the class.') }}</p>
    @endif
</x-layouts.print>
