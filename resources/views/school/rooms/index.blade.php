<x-layouts.app :title="__('Room bookings')" :subtitle="__('Book a shared room such as a lab or the hall. Rooms already used by the timetable at that time cannot be booked.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Rooms') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @forelse ($rooms as $room)
                        <a href="{{ route('school.rooms.show', $room) }}" class="card block p-4 text-sm hover:border-indigo-300">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900">{{ $room->name }}</span>
                                @if (! $room->is_active)
                                    <x-badge color="slate">{{ __('Not bookable') }}</x-badge>
                                @elseif ($room->capacity)
                                    <x-badge color="indigo">{{ trans_choice('{1} :count seat|[2,*] :count seats', $room->capacity) }}</x-badge>
                                @endif
                            </div>
                            @if ($room->description)
                                <p class="mt-1 text-xs text-slate-500">{{ $room->description }}</p>
                            @endif
                        </a>
                    @empty
                        <div class="sm:col-span-2">
                            <x-empty-state icon="building" :title="__('No rooms to book yet')">{{ $canManage ? __('Add the shared rooms staff can book, such as a lab or the hall.') : __('The academic director adds the rooms staff can book.') }}</x-empty-state>
                        </div>
                    @endforelse
                </div>
            </section>

            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Your bookings') }}</h2>
                @forelse ($mine as $booking)
                    <article class="card mb-2 flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                        <span>
                            <span class="font-semibold text-slate-900">{{ $booking->room->name }}</span>
                            <span class="text-slate-500">· {{ $booking->booked_on->translatedFormat('D, M j') }} · {{ $booking->timeRange() }}</span>
                            <span class="block text-slate-600">{{ $booking->purpose }}@if ($booking->section) · {{ $booking->section->label() }}@endif</span>
                        </span>
                        <form method="POST" action="{{ route('school.rooms.cancel', $booking) }}" data-confirm="{{ __('Cancel this booking?') }}">
                            @csrf
                            <button class="text-xs text-red-700 hover:underline">{{ __('Cancel') }}</button>
                        </form>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">{{ __('You have no room bookings coming up. Open a room to book it.') }}</p>
                @endforelse
            </section>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Booked today')">
                @forelse ($todays as $booking)
                    <p class="border-b border-slate-100 py-2 text-sm last:border-0">
                        <span class="font-medium text-slate-900">{{ $booking->timeRange() }} · {{ $booking->room->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $booking->purpose }} · {{ $booking->membership?->user?->name }}</span>
                    </p>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No rooms are booked today.') }}</p>
                @endforelse
            </x-panel>

            @if ($canManage)
                <x-panel :title="__('New room')">
                    <form method="POST" action="{{ route('school.rooms.store') }}" class="space-y-4">
                        @csrf
                        @include('school.rooms.fields', ['room' => null])
                        <x-button>{{ __('Add room') }}</x-button>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
