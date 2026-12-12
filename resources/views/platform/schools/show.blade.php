<x-layouts.app :title="$school->name">
    <div class="mb-6 grid gap-6 md:grid-cols-2">
        <dl class="grid grid-cols-3 gap-2 rounded-xl border border-slate-200 bg-white p-6 text-sm">
            <dt class="text-slate-500">{{ __('Code') }}</dt><dd class="col-span-2">{{ $school->code }}</dd>
            <dt class="text-slate-500">{{ __('Status') }}</dt><dd class="col-span-2">{{ $school->status->label() }}</dd>
            <dt class="text-slate-500">{{ __('Time zone') }}</dt><dd class="col-span-2">{{ $school->timezone }}</dd>
            <dt class="text-slate-500">{{ __('Email') }}</dt><dd class="col-span-2">{{ $school->email ?? '—' }}</dd>
            <dt class="text-slate-500">{{ __('City') }}</dt><dd class="col-span-2">{{ $school->city ?? '—' }}</dd>
        </dl>

        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-3 font-semibold">{{ __('Change status') }}</h2>
            @forelse ($school->status->allowedTransitions() as $target)
                <form method="POST" action="{{ route('platform.schools.status', $school) }}" class="mb-2 inline-block">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $target->value }}">
                    <x-button>{{ $target === \App\Domains\Tenancy\Enums\SchoolStatus::Active ? __('Activate') : __('Mark as :status', ['status' => $target->label()]) }}</x-button>
                </form>
            @empty
                <p class="text-sm text-slate-500">{{ __('Archived schools cannot be changed.') }}</p>
            @endforelse
        </div>
    </div>

    <h2 class="mb-3 text-lg font-semibold">{{ __('Members') }}</h2>
    @if ($memberships->isEmpty())
        <x-empty-state :title="__('No members')" />
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-4 py-2">{{ __('Name') }}</th><th class="px-4 py-2">{{ __('Email') }}</th><th class="px-4 py-2">{{ __('Roles') }}</th><th class="px-4 py-2">{{ __('Status') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($memberships as $membership)
                        <tr>
                            <td class="px-4 py-2">{{ $membership->user->name }}</td>
                            <td class="px-4 py-2">{{ $membership->user->email }}</td>
                            <td class="px-4 py-2">{{ $membership->roles->pluck('name')->join(', ') }}</td>
                            <td class="px-4 py-2">{{ $membership->membership_status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
