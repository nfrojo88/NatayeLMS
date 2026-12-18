<x-layouts.app :title="$room->name" :subtitle="collect([$room->capacity ? trans_choice('{1} :count seat|[2,*] :count seats', $room->capacity) : null, $room->description])->filter()->join(' · ') ?: __('Shared room')">
    <p class="mb-4 text-sm"><a href="{{ route('school.rooms.index') }}" class="text-indigo-700 hover:underline">← {{ __('Room bookings') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('school.rooms.show', [$room, 'week' => $monday->subWeek()->toDateString()]) }}" class="btn btn-secondary btn-sm">← {{ __('Previous week') }}</a>
                <span class="text-sm font-medium text-slate-700">{{ $monday->translatedFormat('M j') }} – {{ $monday->addDays(6)->translatedFormat('M j, Y') }}</span>
                <a href="{{ route('school.rooms.show', [$room, 'week' => $monday->addWeek()->toDateString()]) }}" class="btn btn-secondary btn-sm">{{ __('Next week') }} →</a>
            </div>

            <div class="space-y-3">
                @foreach ($days as $day)
                    <section @class(['card p-4', 'border-indigo-300' => $day['date']->toDateString() === $today])>
                        <h2 class="text-sm font-semibold text-slate-900">
                            {{ $day['date']->translatedFormat('l, M j') }}
                            @if ($day['date']->toDateString() === $today) <x-badge color="indigo">{{ __('Today') }}</x-badge> @endif
                        </h2>
                        @forelse ($day['items'] as $item)
                            <div class="mt-2 flex flex-wrap items-start justify-between gap-2 border-t border-slate-100 pt-2 text-sm">
                                <span>
                                    <span class="font-medium tabular-nums text-slate-900">{{ $item['time'] }}</span>
                                    <span class="text-slate-700">· {{ $item['title'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item['booking'] ? __('Booked by :name', ['name' => $item['who']]) : __('Timetabled lesson').($item['who'] ? ' · '.$item['who'] : '') }}</span>
                                </span>
                                @php($booking = $item['booking'])
                                @if ($booking && $day['date']->toDateString() >= $today)
                                    @if ($booking->membership_id === $me)
                                        <form method="POST" action="{{ route('school.rooms.cancel', $booking) }}" data-confirm="{{ __('Cancel this booking?') }}">
                                            @csrf
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Cancel') }}</button>
                                        </form>
                                    @elseif ($canManage)
                                        <form method="POST" action="{{ route('school.rooms.cancel', $booking) }}" class="flex items-center gap-2" data-confirm="{{ __('Cancel this booking? The member of staff will be told.') }}">
                                            @csrf
                                            <input name="cancel_reason" required maxlength="200" placeholder="{{ __('Reason') }}" aria-label="{{ __('Reason') }}" class="input py-1 text-xs">
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Cancel') }}</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        @empty
                            <p class="mt-1 text-sm text-slate-500">{{ __('Free all day.') }}</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
        </div>

        <div class="space-y-6">
            @if ($room->is_active)
                <x-panel :title="__('Book this room')">
                    @error('cancel_reason') <p class="mb-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    @error('booking') <p class="mb-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    <form method="POST" action="{{ route('school.rooms.book', $room) }}" class="space-y-4">
                        @csrf
                        <x-field :label="__('Day')" name="booked_on" type="date" :value="old('booked_on', max($today, $monday->toDateString()))" :min="$today" required />
                        <x-field :label="__('Starts')" name="starts_at" type="time" :value="old('starts_at', '10:00')" required />
                        <x-field :label="__('Ends')" name="ends_at" type="time" :value="old('ends_at', '11:00')" required />
                        <x-field :label="__('What for')" name="purpose" :value="old('purpose')" required maxlength="120" :hint="__('For example: chemistry practical, staff meeting, rehearsal.')" />
                        <x-select :label="__('Class (optional)')" name="section_id" :placeholder="__('No class')">
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>{{ $section->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-button>{{ __('Book the room') }}</x-button>
                    </form>
                </x-panel>
            @else
                <x-panel :title="__('Not bookable')">
                    <p class="text-sm text-slate-600">{{ __('This room is closed for booking. Bookings already made are kept.') }}</p>
                </x-panel>
            @endif

            @if ($canManage)
                <x-panel :title="__('Room details')">
                    <form method="POST" action="{{ route('school.rooms.update', $room) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        @include('school.rooms.fields', ['room' => $room])
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active))>
                            {{ __('Staff can book this room') }}
                        </label>
                        <x-button variant="secondary">{{ __('Save room') }}</x-button>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
