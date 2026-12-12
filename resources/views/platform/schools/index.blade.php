<x-layouts.app :title="__('Schools')">
    <div class="mb-4 flex justify-end">
        <a href="{{ route('platform.schools.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Add school') }}</a>
    </div>

    @if ($schools->isEmpty())
        <x-empty-state :title="__('No schools yet')" :action="route('platform.schools.create')" :action-label="__('Add the first school')">
            {{ __('Add a school to invite its School Admin.') }}
        </x-empty-state>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-4 py-2">{{ __('Name') }}</th><th class="px-4 py-2">{{ __('Code') }}</th><th class="px-4 py-2">{{ __('City') }}</th><th class="px-4 py-2">{{ __('Status') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($schools as $school)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('platform.schools.show', $school) }}" class="text-indigo-700 hover:underline">{{ $school->name }}</a></td>
                            <td class="px-4 py-2">{{ $school->code }}</td>
                            <td class="px-4 py-2">{{ $school->city ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $school->status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $schools->links() }}</div>
    @endif
</x-layouts.app>
