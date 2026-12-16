<x-layouts.app :title="__('Parent meetings')" :subtitle="__('Offer times for parent–teacher meetings. Parents of the students you teach this year can book one time with you for each child.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Offer meeting times')" class="lg:col-span-1">
            <form method="POST" action="{{ route('school.meetings.store') }}" class="space-y-4">
                @csrf
                <x-field :label="__('Day')" name="date" type="date" :value="$today->toDateString()" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-field :label="__('From')" name="from" type="time" value="14:00" required />
                    <x-field :label="__('Until')" name="to" type="time" value="16:00" required />
                </div>
                <x-select :label="__('Each meeting')" name="length" required>
                    @foreach ($lengths as $minutes)
                        <option value="{{ $minutes }}" @selected((int) old('length', 15) === $minutes)>{{ __(':count minutes', ['count' => $minutes]) }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Where (optional)')" name="location" :hint="__('A room, or say that you will phone the parent.')" />
                <x-button>{{ __('Add times') }}</x-button>
            </form>
        </x-panel>

        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Coming up')">
                @error('cancel_reason') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror
                @forelse ($upcoming as $day => $slots)
                    <h3 class="mt-4 mb-2 text-sm font-semibold first:mt-0">
                        {{ $school->local($slots->first()->starts_at, 'l, M j') }}
                        <span class="font-normal text-slate-500">· {{ trans_choice(':count booked|:count booked', $slots->filter->isBooked()->count(), ['count' => $slots->filter->isBooked()->count()]) }} / {{ $slots->count() }}</span>
                    </h3>
                    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm">
                        @foreach ($slots as $slot)
                            <li class="flex flex-wrap items-start gap-x-4 gap-y-1 px-3 py-2">
                                <span class="w-28 shrink-0 tabular-nums">{{ $school->local($slot->starts_at, 'H:i') }}–{{ $school->local($slot->ends_at, 'H:i') }}</span>
                                <span class="min-w-0 flex-1">
                                    @if ($slot->isCancelled())
                                        <x-badge color="slate">{{ __('Cancelled') }}</x-badge>
                                        <span class="text-slate-500">{{ $slot->student?->fullName() }}</span>
                                    @elseif ($slot->isBooked())
                                        <span class="font-medium">{{ $slot->student?->fullName() }}</span>
                                        <span class="text-slate-500">· {{ $slot->student?->activeEnrollment?->section->label() }}</span>
                                        <span class="block text-xs text-slate-500">{{ __('Booked by :name', ['name' => $slot->bookedBy?->name ?? __('a parent')]) }}</span>
                                        @if ($slot->parent_note)
                                            <span class="mt-1 block text-slate-700">“{{ $slot->parent_note }}”</span>
                                        @endif
                                    @else
                                        <span class="text-slate-500">{{ __('Free') }}</span>
                                    @endif
                                    @if ($slot->location)
                                        <span class="block text-xs text-slate-500">{{ $slot->location }}</span>
                                    @endif
                                </span>
                                @unless ($slot->isCancelled())
                                    @if ($slot->isBooked())
                                        <details class="text-xs">
                                            <summary class="cursor-pointer text-red-700">{{ __('Cancel') }}</summary>
                                            <form method="POST" action="{{ route('school.meetings.withdraw', $slot) }}" class="mt-2 flex gap-2">
                                                @csrf
                                                <input name="cancel_reason" class="input py-1 text-xs" required maxlength="255" placeholder="{{ __('Reason for the family') }}" aria-label="{{ __('Reason for the family') }}">
                                                <button class="btn btn-secondary btn-sm">{{ __('Cancel meeting') }}</button>
                                            </form>
                                        </details>
                                    @else
                                        <form method="POST" action="{{ route('school.meetings.withdraw', $slot) }}">
                                            @csrf
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                        </form>
                                    @endif
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <x-empty-state icon="calendar" :title="__('No meeting times yet')">{{ __('Add times on the left. Parents are not notified; tell them in class or in an announcement that they can book.') }}</x-empty-state>
                @endforelse
            </x-panel>

            @if ($past->isNotEmpty())
                <x-panel :title="__('Last 14 days')">
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($past as $slot)
                            <li class="flex gap-4 py-2">
                                <span class="w-36 shrink-0 tabular-nums text-slate-500">{{ $school->local($slot->starts_at, 'M j, H:i') }}</span>
                                <span>{{ $slot->student?->fullName() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
