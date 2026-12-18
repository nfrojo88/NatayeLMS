<x-layouts.app :title="__('Health and emergency information · :name', ['name' => $student->fullName()])"
    :subtitle="($family ?? false) ? __('Tell the school about allergies, medical conditions and medicines, and what to do in an emergency. Teachers of :name can read this.', ['name' => $student->first_name]) : __('Shared with the student\'s teachers so they can act quickly. Each time staff open this page it is recorded in the audit log.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    @php($labels = [
        'allergies' => [__('Allergies'), __('Foods, medicines, insect stings… and how serious they are.')],
        'conditions' => [__('Medical conditions'), __('For example asthma, diabetes, epilepsy, or a condition that affects sport.')],
        'medications' => [__('Medicines'), __('Medicines taken at school, or kept at school for emergencies, and when.')],
        'emergency_plan' => [__('In an emergency'), __('What staff should do, and who to call first.')],
    ])

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Health information')" class="lg:col-span-2">
            @if ($canEdit)
                <form method="POST" action="{{ $action }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @foreach ($labels as $field => [$label, $hint])
                        <x-textarea :label="$label" :name="$field" rows="2" :value="$health->{$field}" :hint="$hint" maxlength="{{ \App\Domains\People\Models\StudentHealth::MAX_LENGTH }}" />
                    @endforeach
                    <x-select :label="__('Blood group (optional)')" name="blood_group" :placeholder="__('Not known')" class="w-40">
                        @foreach ($bloodGroups as $group)
                            <option value="{{ $group }}" @selected(old('blood_group', $health->blood_group) === $group)>{{ $group }}</option>
                        @endforeach
                    </x-select>
                    <x-button>{{ __('Save') }}</x-button>
                    <p class="text-xs text-slate-500">{{ __('Leave a box empty if it does not apply. Emptying every box removes the record.') }}</p>
                </form>
            @elseif (! $health->exists)
                <p class="text-sm text-slate-500">{{ __('No health information has been given for this student.') }}</p>
            @else
                <dl class="space-y-4 text-sm">
                    @foreach ($labels as $field => [$label, $hint])
                        <div>
                            <dt class="font-medium text-slate-700">{{ $label }}</dt>
                            <dd @class(['mt-1 whitespace-pre-line', 'font-semibold text-red-800' => in_array($field, ['allergies', 'conditions'], true) && filled($health->{$field}), 'text-slate-500' => blank($health->{$field})])>{{ $health->{$field} ?: __('None given') }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="font-medium text-slate-700">{{ __('Blood group') }}</dt>
                        <dd class="mt-1">{{ $health->blood_group ?: __('Not known') }}</dd>
                    </div>
                </dl>
            @endif
        </x-panel>

        <div class="space-y-4">
            @if ($health->exists)
                <div @class(['rounded-xl px-4 py-3 text-sm', 'bg-red-50 text-red-800' => $health->hasAlert(), 'bg-slate-100 text-slate-700' => ! $health->hasAlert()])>
                    {{ $health->hasAlert() ? __('Teachers see a health mark next to this student on the attendance register.') : __('No allergy or condition, so no mark is shown on registers.') }}
                </div>
                <p class="text-xs text-slate-500">{{ __('Last changed :date by :name', ['date' => $health->updated_at->translatedFormat('M j, Y'), 'name' => $health->updatedBy?->name ?? __('someone no longer here')]) }}</p>
            @endif
            @unless ($family ?? false)
                <p class="text-xs text-slate-500">{{ __('Parents can update this from their child\'s page. Staff who manage students can change it here.') }}</p>
            @endunless
        </div>
    </div>
</x-layouts.app>
