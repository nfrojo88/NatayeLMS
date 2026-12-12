<x-layouts.app :title="$scale->exists ? __('Edit grading scale') : __('New grading scale')">
    <p class="mb-4 text-sm"><a href="{{ route('school.grading.index') }}" class="text-indigo-700 hover:underline">← {{ __('Grading scales') }}</a></p>

    <x-panel class="max-w-3xl">
        <form method="POST" action="{{ $scale->exists ? route('school.grading.update', $scale) : route('school.grading.store') }}" class="space-y-4">
            @csrf
            @if ($scale->exists) @method('PUT') @endif
            <x-field :label="__('Name')" name="name" :value="$scale->name" maxlength="100" required />

            <p class="text-sm text-slate-600">{{ __('Bands must cover 0 to 100 % without gaps or overlaps (for example 80–89.99 and 90–100). Leave unused rows empty.') }}</p>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-slate-600"><tr><th class="py-1 pr-2">{{ __('Grade') }}</th><th class="py-1 pr-2">{{ __('From %') }}</th><th class="py-1 pr-2">{{ __('To %') }}</th><th class="py-1 pr-2">{{ __('Points') }}</th><th class="py-1">{{ __('Remark') }}</th></tr></thead>
                    <tbody>
                        @for ($i = 0; $i < max(8, $bands->count() + 2); $i++)
                            @php($band = $bands->get($i))
                            <tr>
                                <td class="py-1 pr-2"><input name="bands[{{ $i }}][label]" value="{{ old("bands.$i.label", $band?->label) }}" maxlength="20" aria-label="{{ __('Grade :row', ['row' => $i + 1]) }}" class="w-20 rounded-md border border-slate-300 px-2 py-1"></td>
                                <td class="py-1 pr-2"><input name="bands[{{ $i }}][min_percent]" type="number" step="0.01" min="0" max="100" value="{{ old("bands.$i.min_percent", $band ? (float) $band->min_percent : '') }}" aria-label="{{ __('From % :row', ['row' => $i + 1]) }}" class="w-24 rounded-md border border-slate-300 px-2 py-1"></td>
                                <td class="py-1 pr-2"><input name="bands[{{ $i }}][max_percent]" type="number" step="0.01" min="0" max="100" value="{{ old("bands.$i.max_percent", $band ? (float) $band->max_percent : '') }}" aria-label="{{ __('To % :row', ['row' => $i + 1]) }}" class="w-24 rounded-md border border-slate-300 px-2 py-1"></td>
                                <td class="py-1 pr-2"><input name="bands[{{ $i }}][grade_point]" type="number" step="0.01" min="0" max="10" value="{{ old("bands.$i.grade_point", $band?->grade_point !== null ? (float) $band->grade_point : '') }}" aria-label="{{ __('Points :row', ['row' => $i + 1]) }}" class="w-20 rounded-md border border-slate-300 px-2 py-1"></td>
                                <td class="py-1"><input name="bands[{{ $i }}][remark]" value="{{ old("bands.$i.remark", $band?->remark) }}" maxlength="255" aria-label="{{ __('Remark :row', ['row' => $i + 1]) }}" class="w-full rounded-md border border-slate-300 px-2 py-1"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            @error('bands') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            <x-button>{{ __('Save scale') }}</x-button>
        </form>
    </x-panel>
</x-layouts.app>
