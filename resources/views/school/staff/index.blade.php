<x-layouts.app :title="__('Staff')">
    @can('staff.invite')
        <div class="mb-4 flex justify-end">
            <a href="{{ route('school.staff.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Invite staff') }}</a>
        </div>
    @endcan

    @if ($staff->isEmpty())
        <x-empty-state :title="__('No staff yet')">{{ __('Invite teachers and administrators to get started.') }}</x-empty-state>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-4 py-2">{{ __('Name') }}</th><th class="px-4 py-2">{{ __('Email') }}</th><th class="px-4 py-2">{{ __('Roles') }}</th><th class="px-4 py-2">{{ __('Status') }}</th><th class="px-4 py-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($staff as $membership)
                        <tr>
                            <td class="px-4 py-2">{{ $membership->user->name }}</td>
                            <td class="px-4 py-2">{{ $membership->user->email }}</td>
                            <td class="px-4 py-2">{{ $membership->roles->pluck('name')->join(', ') }}</td>
                            <td class="px-4 py-2">{{ $membership->membership_status->label() }}</td>
                            <td class="px-4 py-2 text-right">
                                @can('update', $membership)
                                    <a href="{{ route('school.staff.edit', $membership) }}" class="text-indigo-700 hover:underline">{{ __('Edit') }}</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
