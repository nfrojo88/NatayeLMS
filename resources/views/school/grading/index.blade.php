<x-layouts.app :title="__('Grading scales')">
    <div class="mb-6 flex justify-end">
        <a href="{{ route('school.grading.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('New scale') }}</a>
    </div>

    @forelse ($scales as $scale)
        <x-panel class="mb-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">{{ $scale->name }} @if ($scale->is_default) <x-badge color="green">{{ __('Default') }}</x-badge> @endif</h2>
                <div class="flex items-center gap-3 text-sm">
                    <a href="{{ route('school.grading.edit', $scale) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                    @unless ($scale->is_default)
                        <form method="POST" action="{{ route('school.grading.default', $scale) }}">@csrf <button class="text-indigo-700 hover:underline">{{ __('Make default') }}</button></form>
                    @endunless
                </div>
            </div>
            <x-table :headers="[__('Grade'), __('From %'), __('To %'), __('Points'), __('Remark')]">
                @foreach ($scale->bands->sortByDesc('min_percent') as $band)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $band->label }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ (float) $band->min_percent }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ (float) $band->max_percent }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ $band->grade_point !== null ? (float) $band->grade_point : '—' }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $band->remark }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-panel>
    @empty
        <x-empty-state :title="__('No grading scale')" :action="route('school.grading.create')" :action-label="__('Create one')">{{ __('Results show a percentage only until a default scale exists.') }}</x-empty-state>
    @endforelse
</x-layouts.app>
