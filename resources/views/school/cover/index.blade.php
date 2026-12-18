<x-layouts.app :title="__('Cover lessons')" :subtitle="__('Record a teacher who is away, then choose who covers each of their periods. Cover teachers are notified and see the lesson on their timetable.')">
    <div class="mb-4 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('school.cover.sheet') }}" class="btn btn-secondary btn-sm">{{ __('Print today\'s cover sheet') }}</a>
        <a href="{{ route('school.cover.sheet', ['date' => $today->addDay()->toDateString()]) }}" class="text-indigo-700 hover:underline self-center">{{ __('Tomorrow\'s sheet') }}</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Record an absence')" class="lg:col-span-1">
            <form method="POST" action="{{ route('school.cover.store') }}" class="space-y-4">
                @csrf
                <x-select :label="__('Teacher')" name="membership_id" required :placeholder="__('Choose a teacher')">
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((int) old('membership_id') === $teacher->id)>{{ $teacher->user->name }}</option>
                    @endforeach
                </x-select>
                <div class="grid grid-cols-2 gap-3">
                    <x-field :label="__('First day')" name="starts_on" type="date" :value="old('starts_on', $today->toDateString())" required />
                    <x-field :label="__('Last day')" name="ends_on" type="date" :value="old('ends_on', $today->toDateString())" required />
                </div>
                <x-select :label="__('Reason')" name="reason" required>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Note (optional)')" name="note" :value="old('note')" maxlength="300" :hint="__('Seen by staff who manage cover only. For example: work is left in the staffroom.')" />
                <x-button>{{ __('Record absence') }}</x-button>
            </form>
        </x-panel>

        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Away now or soon')">
                @include('school.cover._list', ['absences' => $current, 'empty' => __('No teacher is recorded as away today or later.')])
            </x-panel>
            @if ($past->isNotEmpty())
                <x-panel :title="__('Last two weeks')">
                    @include('school.cover._list', ['absences' => $past, 'empty' => ''])
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
