<x-layouts.app :title="__('Absences of :name', ['name' => $student->first_name])">
    <p class="mb-4 text-sm"><a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a></p>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Report an absence')">
            <p class="mb-4 text-sm text-slate-600">{{ __('Tell the school when :name is or was away. When the school accepts the note, the absence is marked as excused.', ['name' => $student->first_name]) }}</p>
            <form method="POST" action="{{ route('family.absences.store', $student) }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field :label="__('First day')" name="starts_on" type="date" :value="$today->toDateString()" required />
                    <x-field :label="__('Last day (if more than one)')" name="ends_on" type="date" />
                </div>
                <x-select :label="__('Reason')" name="reason" required>
                    @foreach (\App\Domains\Attendance\Enums\AbsenceReason::cases() as $reason)
                        <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </x-select>
                <x-textarea :label="__('More details (optional)')" name="details" rows="3" maxlength="1000" :hint="__('Do not include medical details the school does not need.')" />
                <x-button>{{ __('Send note') }}</x-button>
            </form>
        </x-panel>

        <x-panel :title="__('Notes')">
            @error('note') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror
            @forelse ($notes as $note)
                <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ $note->dateLabel() }}</span>
                        <span class="text-slate-600">{{ $note->reason->label() }}</span>
                        <x-badge :color="$note->status->color()">{{ $note->status->label() }}</x-badge>
                    </div>
                    @if ($note->details)<p class="mt-1 text-slate-600">{{ $note->details }}</p>@endif
                    @if ($note->review_note)<p class="mt-1 text-slate-700">{{ __('School: :reply', ['reply' => $note->review_note]) }}</p>@endif
                    @if ($note->isPending())
                        <form method="POST" action="{{ route('family.absences.withdraw', [$student, $note]) }}" class="mt-2" data-confirm="{{ __('Withdraw this note?') }}">
                            @csrf
                            <button class="text-xs text-red-700 hover:underline">{{ __('Withdraw') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No notes yet.') }}</p>
            @endforelse
        </x-panel>
    </div>
</x-layouts.app>
