<x-layouts.app :title="'Import: '.$import->original_filename">
    <p class="mb-6 text-sm"><a href="{{ route('school.imports.index') }}" class="text-indigo-700 hover:underline">← All imports</a></p>

    @if (in_array($import->status, ['pending', 'processing'], true))
        <x-panel>
            <p class="text-sm">This file is still being imported. <a href="{{ request()->url() }}" class="text-indigo-700 hover:underline">Refresh</a> to see the result.</p>
        </x-panel>
    @else
        @php $summary = $import->summary_json ?? ['created' => 0, 'failed' => 0, 'errors' => []]; @endphp
        <div class="mb-6 flex gap-4 text-sm">
            <x-badge color="green">{{ $summary['created'] }} added</x-badge>
            <x-badge :color="$summary['failed'] ? 'red' : 'slate'">{{ $summary['failed'] }} failed</x-badge>
            <span class="text-slate-500">{{ ucfirst($import->import_type) }} · {{ ucfirst($import->status) }}</span>
        </div>

        @if (! empty($summary['errors']))
            <x-table :headers="['Row', 'Problem']">
                @foreach ($summary['errors'] as $error)
                    <tr>
                        <td class="px-4 py-2 align-top font-mono text-xs">{{ $error['row'] ?? '—' }}</td>
                        <td class="px-4 py-2">
                            <ul class="list-inside list-disc">
                                @foreach ($error['messages'] as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @endforeach
            </x-table>
            <p class="mt-3 text-sm text-slate-500">Fix these rows and upload them again; rows that were added are kept.</p>
        @else
            <x-panel><p class="text-sm">All rows were imported.</p></x-panel>
        @endif
    @endif
</x-layouts.app>
