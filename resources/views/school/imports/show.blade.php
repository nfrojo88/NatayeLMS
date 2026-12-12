<x-layouts.app :title="'Import: '.$import->original_filename">
    <p class="mb-6 text-sm"><a href="{{ route('school.imports.index') }}" class="text-indigo-700 hover:underline">← {{ __('All imports') }}</a></p>

    @if (in_array($import->status, ['pending', 'processing'], true))
        <x-panel>
            <p class="text-sm">{{ __('This file is still being imported.') }} {!! __(':refresh to see the result.', ['refresh' => '<a href="'.e(request()->url()).'" class="text-indigo-700 hover:underline">'.e(__('Refresh')).'</a>']) !!}</p>
        </x-panel>
    @else
        @php $summary = $import->summary_json ?? ['created' => 0, 'failed' => 0, 'errors' => []]; @endphp
        <div class="mb-6 flex gap-4 text-sm">
            <x-badge color="green">{{ __(':count added', ['count' => $summary['created']]) }}</x-badge>
            <x-badge :color="$summary['failed'] ? 'red' : 'slate'">{{ __(':count failed', ['count' => $summary['failed']]) }}</x-badge>
            <span class="text-slate-500">{{ __(ucfirst($import->import_type)) }} · {{ __(ucfirst($import->status)) }}</span>
        </div>

        @if (! empty($summary['errors']))
            <x-table :headers="[__('Row'), __('Problem')]">
                @foreach ($summary['errors'] as $error)
                    <tr>
                        <td class="px-4 py-2 align-top font-medium tabular-nums tracking-tight text-xs">{{ $error['row'] ?? '—' }}</td>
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
            <p class="mt-3 text-sm text-slate-500">{{ __('Fix these rows and upload them again; rows that were added are kept.') }}</p>
        @else
            <x-panel><p class="text-sm">{{ __('All rows were imported.') }}</p></x-panel>
        @endif
    @endif
</x-layouts.app>
