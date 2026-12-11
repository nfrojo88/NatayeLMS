<x-layouts.app :title="$membership->user->name">
    <div class="grid max-w-3xl gap-6">
        <form method="POST" action="{{ route('school.staff.update', $membership) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf @method('PUT')
            <p class="text-sm text-slate-600">{{ $membership->user->email }} · {{ $membership->membership_status->label() }}</p>
            @include('school.staff._roles', ['selected' => $membership->roles->pluck('code')->all()])
            <x-button>Save roles</x-button>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-2 font-semibold">Access</h2>
            @if ($membership->membership_status === \App\Domains\Tenancy\Enums\MembershipStatus::Suspended)
                <form method="POST" action="{{ route('school.staff.reactivate', $membership) }}">
                    @csrf
                    <x-button>Restore access</x-button>
                </form>
            @elseif ($membership->user_id !== auth()->id())
                <form method="POST" action="{{ route('school.staff.suspend', $membership) }}">
                    @csrf
                    <x-button variant="danger">Suspend access</x-button>
                </form>
            @else
                <p class="text-sm text-slate-500">You can't suspend your own access.</p>
            @endif
        </div>
    </div>
</x-layouts.app>
