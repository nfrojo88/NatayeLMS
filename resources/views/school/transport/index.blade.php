<x-layouts.app :title="__('School buses')" :subtitle="trans_choice('{0} No students take a school bus yet.|{1} :count student takes a school bus.|[2,*] :count students take a school bus.', $riders)">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($routes as $route)
                <a href="{{ route('school.transport.show', $route) }}" class="card block p-4 text-sm hover:border-indigo-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $route->name }}</span>
                        <span class="flex gap-2">
                            @if ($route->isFull())
                                <x-badge color="amber">{{ __('Full') }}</x-badge>
                            @endif
                            <x-badge color="indigo">{{ $route->seats ? __(':count of :seats seats', ['count' => $route->riders_count, 'seats' => $route->seats]) : trans_choice('{0} No students|{1} :count student|[2,*] :count students', $route->riders_count) }}</x-badge>
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ collect([$route->vehicle, $route->driver_name ? __('Driver: :name', ['name' => $route->driver_name]) : null, trans_choice('{0} no stops yet|{1} :count stop|[2,*] :count stops', $route->stops_count)])->filter()->join(' · ') }}</p>
                </a>
            @empty
                <x-empty-state icon="truck" :title="__('No bus routes yet')">{{ __('Add each route your buses take, then its stops and the students who ride it.') }}</x-empty-state>
            @endforelse
        </div>

        <x-panel :title="__('New route')">
            <form method="POST" action="{{ route('school.transport.store') }}" class="space-y-4">
                @csrf
                @include('school.transport.fields', ['route' => null])
                <x-button>{{ __('Create route') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
