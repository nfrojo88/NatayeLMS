<x-layouts.app :title="__('Imports')">
    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Upload a CSV file')" class="lg:order-2">
            <form method="POST" action="{{ route('school.imports.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-select :label="__('What are you importing?')" name="import_type" required>
                    @foreach ($types as $type)
                        <option value="{{ $type }}">{{ __(ucfirst($type)) }}</option>
                    @endforeach
                </x-select>
                <label class="block text-sm">
                    <span class="mb-1 block font-medium text-slate-700">{{ __('CSV file (max 2 MB)') }} <span class="text-red-600">*</span></span>
                    <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm">
                </label>
                <x-button>{{ __('Upload and import') }}</x-button>
            </form>
            <div class="mt-6 space-y-2 text-sm">
                <p class="font-medium">{{ __('Templates') }}</p>
                @foreach ($types as $type)
                    <a href="{{ route('school.imports.template', $type) }}" class="block text-indigo-700 hover:underline">{{ __('Download :type template', ['type' => __(ucfirst($type))]) }}</a>
                @endforeach
                <p class="text-xs text-slate-500">
                    {{ __('Students: dates as YYYY-MM-DD; "grade" and "section" place the student in the current academic year.') }}
                    {{ __('Staff: roles separated by ";" (school_admin, registrar, academic_director, teacher).') }}
                </p>
            </div>
        </x-panel>

        <div class="lg:col-span-2 lg:order-1">
            @if ($imports->isEmpty())
                <x-empty-state :title="__('No imports yet')">{{ __('Upload a CSV file to add many students or staff at once.') }}</x-empty-state>
            @else
                <x-table :headers="[__('File'), __('Type'), __('Status'), __('Result'), __('Uploaded')]">
                    @foreach ($imports as $import)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('school.imports.show', $import) }}" class="text-indigo-700 hover:underline">{{ $import->original_filename }}</a></td>
                            <td class="px-4 py-2">{{ __(ucfirst($import->import_type)) }}</td>
                            <td class="px-4 py-2">{{ __(ucfirst($import->status)) }}</td>
                            <td class="px-4 py-2">
                                @if ($import->summary_json)
                                    {{ __(':added added · :failed failed', ['added' => $import->summary_json['created'], 'failed' => $import->summary_json['failed']]) }}
                                @else — @endif
                            </td>
                            <td class="px-4 py-2 text-slate-500">{{ $currentSchool->local($import->created_at, 'M j, Y H:i') }} · {{ $import->createdBy?->name }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </div>
    </div>
</x-layouts.app>
