<x-layouts.app :title="__('Meet a teacher of :name', ['name' => $student->first_name])" :subtitle="__('Choose a time a teacher has offered. You can book one meeting with each teacher, and cancel it up to an hour before.')">
    <p class="mb-4 text-sm"><a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a></p>

    @error('slot') <p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror

    @if ($booked->isNotEmpty() || $cancelled->isNotEmpty())
        <x-panel :title="__('Your meetings')" class="mb-6">
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($booked as $slot)
                    @php($teacher = $teachers->firstWhere('id', $slot->teacher_membership_id))
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                        <span class="w-full font-medium tabular-nums sm:w-auto">{{ $school->local($slot->starts_at, 'D M j, H:i') }}</span>
                        <span class="flex-1">{{ $teacher?->user->name }} <span class="text-slate-500">· {{ $teacher?->subjects }}</span>
                            @if ($slot->location)<span class="block text-xs text-slate-500">{{ $slot->location }}</span>@endif
                        </span>
                        <x-badge color="green">{{ __('Booked') }}</x-badge>
                        @if ($slot->isOpenForChanges())
                            <form method="POST" action="{{ route('family.meetings.cancel', [$student, $slot]) }}" data-confirm="{{ __('Cancel this meeting?') }}">
                                @csrf
                                <button class="text-xs text-red-700 hover:underline">{{ __('Cancel') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
                @foreach ($cancelled as $slot)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3 text-slate-500">
                        <span class="tabular-nums line-through">{{ $school->local($slot->starts_at, 'D M j, H:i') }}</span>
                        <span class="flex-1">{{ $slot->teacher?->user?->name }} · {{ __('Cancelled by the teacher: :reason', ['reason' => $slot->cancel_reason]) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @forelse ($teachers as $teacher)
        @php($times = $free->get($teacher->id, collect()))
        @php($hasBooking = $booked->contains('teacher_membership_id', $teacher->id))
        <x-panel :title="$teacher->user->name" :description="$teacher->subjects" class="mb-4">
            @if ($hasBooking)
                <p class="text-sm text-slate-600">{{ __('You have a meeting booked with this teacher.') }}</p>
            @elseif ($times->isEmpty())
                <p class="text-sm text-slate-500">{{ __('No free times offered right now. You can also send a message.') }}</p>
            @else
                <form method="POST" action="{{ route('family.meetings.book', $student) }}" class="space-y-3">
                    @csrf
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium">{{ __('Choose a time') }}</legend>
                        @foreach ($times->groupBy(fn ($s) => $school->local($s->starts_at, 'Y-m-d')) as $day => $daySlots)
                            <p class="mt-2 mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $school->local($daySlots->first()->starts_at, 'l, M j') }}@if ($daySlots->first()->location) · {{ $daySlots->first()->location }}@endif</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($daySlots as $slot)
                                    <label class="cursor-pointer rounded-lg border border-slate-200 px-3 py-1.5 text-sm tabular-nums has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-800">
                                        <input type="radio" name="slot" value="{{ $slot->id }}" class="sr-only">
                                        {{ $school->local($slot->starts_at, 'H:i') }}
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </fieldset>
                    <x-field :label="__('What would you like to talk about? (optional)')" name="parent_note" :hint="__('The teacher sees this.')" />
                    <x-button>{{ __('Book this time') }}</x-button>
                </form>
            @endif
        </x-panel>
    @empty
        <x-empty-state icon="calendar" :title="__('No teachers to meet yet')">{{ __(':name has no classes with a teacher this year.', ['name' => $student->first_name]) }}</x-empty-state>
    @endforelse
</x-layouts.app>
