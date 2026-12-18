<x-layouts.app :title="__('Clubs')" :subtitle="$manages ? __('Set up clubs and activities and choose a teacher to lead each one.') : __('The clubs you lead.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div @class(['space-y-3', 'lg:col-span-2' => $manages, 'lg:col-span-3' => ! $manages])>
            @forelse ($clubs as $club)
                <a href="{{ route('school.clubs.show', $club) }}" class="card block p-4 text-sm hover:border-indigo-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $club->name }}</span>
                        <span class="flex gap-2">
                            @if ($club->isFull())
                                <x-badge color="amber">{{ __('Full') }}</x-badge>
                            @elseif (! $club->open_to_join)
                                <x-badge>{{ __('Leader adds members') }}</x-badge>
                            @endif
                            <x-badge color="indigo">{{ $club->capacity ? __(':count of :capacity places', ['count' => $club->members_count, 'capacity' => $club->capacity]) : trans_choice('{0} No members|{1} :count member|[2,*] :count members', $club->members_count) }}</x-badge>
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ collect([$club->meets, $club->leader?->user?->name ? __('Led by :name', ['name' => $club->leader->user->name]) : __('No leader yet')])->filter()->join(' · ') }}</p>
                </a>
            @empty
                <x-empty-state icon="user-group" :title="__('No clubs yet')">{{ __('Add the clubs and activities your school runs after lessons.') }}</x-empty-state>
            @endforelse
        </div>

        @if ($manages)
            <x-panel :title="__('New club')">
                <form method="POST" action="{{ route('school.clubs.store') }}" class="space-y-4">
                    @csrf
                    @include('school.clubs.fields', ['club' => null])
                    <x-button>{{ __('Create club') }}</x-button>
                </form>
            </x-panel>
        @endif
    </div>
</x-layouts.app>
