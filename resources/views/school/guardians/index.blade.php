@php use App\Domains\People\Models\Guardian; @endphp
<x-layouts.app :title="__('Guardians')">
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['', __('Guardians'), $summary['guardians']],
            ['waiting', __('Links waiting for verification'), $summary['waiting']],
            ['active', __('Using the portal'), $summary['active']],
            ['invited', __('Invited, not signed in yet'), $summary['invited']],
            ['no_email', __('No email'), $summary['no_email']],
        ] as [$status, $label, $count])
            <a href="{{ route('school.guardians.index', array_filter(['status' => $status])) }}"
               class="rounded-xl border bg-white p-4 hover:border-indigo-400 {{ ($filters['status'] ?? '') === $status ? 'border-indigo-500 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                <span class="block text-2xl font-semibold tabular-nums">{{ $count }}</span>
                <span class="text-sm text-slate-600">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-field :label="__('Search')" name="q" :value="$filters['q'] ?? null" :placeholder="__('Guardian, phone, email or student')" />
        <x-select :label="__('Show')" name="status" :placeholder="__('All')">
            @foreach (\App\Http\Controllers\School\Students\GuardianController::STATUSES as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status === 'waiting' ? __('Links waiting for verification') : Guardian::portalStatusLabel($status) }}</option>
            @endforeach
        </x-select>
        <x-button>{{ __('Filter') }}</x-button>
    </form>

    @if ($guardians->isEmpty())
        <x-empty-state :title="__('No guardians found')">{{ __('Guardians are added on a student\'s page or with the student CSV import.') }}</x-empty-state>
    @else
        <form method="POST" action="{{ route('school.guardians.verify') }}">
            @csrf
            <x-table :headers="[__('Guardian'), __('Children'), __('Parent portal')]">
                @foreach ($guardians as $guardian)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <a href="{{ route('school.guardians.show', $guardian) }}" class="font-medium text-indigo-700 hover:underline">{{ $guardian->full_name }}</a>
                            <span class="block text-xs text-slate-500">{{ collect([$guardian->phone, $guardian->email])->filter()->join(' · ') }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @foreach ($guardian->studentLinks as $link)
                                <div class="flex flex-wrap items-center gap-2 py-0.5">
                                    @if (! $link->isVerified())
                                        <label class="flex items-center gap-2">
                                            <input type="checkbox" name="link_ids[]" value="{{ $link->id }}" data-verify-link>
                                            <span>{{ $link->student->fullName() }}</span>
                                        </label>
                                        <x-badge color="amber">{{ __('Not verified') }}</x-badge>
                                    @else
                                        <span>{{ $link->student->fullName() }}</span>
                                    @endif
                                    <span class="text-xs text-slate-500">{{ $link->relationship }}</span>
                                </div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3">
                            @php($status = $guardian->portalStatus())
                            <x-badge :color="Guardian::portalStatusColor($status)">{{ Guardian::portalStatusLabel($status) }}</x-badge>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="button" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50" data-check-boxes="[data-verify-link]">{{ __('Select all waiting on this page') }}</button>
                <x-button data-confirm="{{ __('Verify the selected links? Only do this after checking each relationship. Guardians with an email are invited to the parent portal.') }}">{{ __('Verify selected') }}</x-button>
                @error('link_ids') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </div>
        </form>

        <div class="mt-4">{{ $guardians->links() }}</div>
    @endif
</x-layouts.app>
