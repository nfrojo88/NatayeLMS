{{-- The add-a-note form; $students is set on class pages to pick a student. --}}
<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @isset($students)
        <x-select :label="__('Student')" name="student_id" required :placeholder="__('Choose a student')">
            @foreach ($students as $s)
                <option value="{{ $s->id }}" @selected((int) old('student_id', request('student')) === $s->id)>{{ $s->fullName() }}</option>
            @endforeach
        </x-select>
    @endisset
    <fieldset>
        <legend class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Type') }} <span class="text-red-600" aria-hidden="true">*</span></legend>
        <div class="flex gap-4 text-sm">
            @foreach ($kinds as $kind)
                <label class="flex items-center gap-2">
                    <input type="radio" name="kind" value="{{ $kind->value }}" @checked(old('kind', 'praise') === $kind->value) required>
                    {{ $kind->label() }}
                </label>
            @endforeach
        </div>
        @error('kind') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
    </fieldset>
    <x-select :label="__('About')" name="category" required>
        @foreach ($categories as $category)
            <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
        @endforeach
    </x-select>
    <x-field :label="__('Day')" name="noted_on" type="date" :value="old('noted_on', $today->toDateString())" :max="$today->toDateString()" required />
    <x-textarea :label="__('What happened')" name="note" rows="3" :value="old('note')" required maxlength="{{ \App\Domains\People\Models\BehaviourNote::MAX_LENGTH }}" :hint="__('Describe what the student did, not the student. Keep to facts.')" />
    <label class="flex items-start gap-2 text-sm">
        <input type="hidden" name="shared_with_family" value="0">
        <input type="checkbox" name="shared_with_family" value="1" class="mt-0.5" @checked(old('shared_with_family'))>
        <span>{{ __('Share with the student and family') }}<span class="block text-xs text-slate-500">{{ __('They are notified and can read the note. Otherwise only staff see it.') }}</span></span>
    </label>
    <x-button>{{ __('Save note') }}</x-button>
</form>
