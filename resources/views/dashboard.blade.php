<x-layouts.app title="Dashboard">
    <div class="mb-6">
        <p class="text-slate-600">{{ $school->name }}</p>
        <p class="text-sm text-slate-500">Your roles: {{ $roles->join(', ') ?: 'none' }}</p>
    </div>

    @if ($school->status->value === 'pending')
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This school is being set up and is not yet activated by the Nataye team.
        </div>
    @endif

    @if ($setup)
        <section class="mb-8">
            <h2 class="mb-3 text-lg font-semibold">School setup</h2>
            <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>Complete the school profile (email, phone, city)</span>
                    @if ($setup['profile_complete'])
                        <span class="text-green-700">Done</span>
                    @else
                        <a href="{{ route('school.settings.edit') }}" class="text-indigo-700 hover:underline">Open settings</a>
                    @endif
                </li>
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>Invite staff</span>
                    <span class="text-slate-600">
                        {{ $setup['active_staff'] }} active · {{ $setup['invited_staff'] }} invited
                        · <a href="{{ route('school.staff.create') }}" class="text-indigo-700 hover:underline">Invite</a>
                    </span>
                </li>
                <li class="flex items-center justify-between px-4 py-3 text-sm text-slate-400">
                    <span>Academic years, grades, sections and subjects</span>
                    <span>Coming in Phase 2</span>
                </li>
            </ul>
        </section>
    @endif

    <x-empty-state title="Nothing here yet">
        Classes, lessons, attendance and results will appear here as they are added.
    </x-empty-state>
</x-layouts.app>
