<x-layouts.guest :title="__('Apply to :school', ['school' => $school->name])" :subtitle="$open ? __('Apply for a place for your child. The school will contact you.') : null">
    @if (! $open)
        <p class="text-sm text-slate-700">{{ __(':school is not taking applications online at the moment. Please contact the school office.', ['school' => $school->name]) }}</p>
        @if ($school->phone)
            <p class="mt-3 text-sm"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="text-indigo-700 hover:underline">{{ $school->phone }}</a></p>
        @endif
    @else
        @if ($intro)
            <p class="mb-5 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $intro }}</p>
        @endif
        <form method="POST" action="{{ route('admissions.submit', $school->slug) }}" class="space-y-4">
            @csrf
            {{-- Left empty by people; filled by robots. --}}
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <p class="text-sm font-semibold text-slate-900">{{ __('The child') }}</p>
            <x-select :label="__('Grade applying for')" name="grade_id" required :placeholder="__('Choose a grade')">
                @foreach ($grades as $grade)
                    <option value="{{ $grade->id }}" @selected((int) old('grade_id') === $grade->id)>{{ $grade->name }}</option>
                @endforeach
            </x-select>
            <x-field :label="__('First name')" name="child_first_name" maxlength="100" required :value="old('child_first_name')" />
            <x-field :label="__('Father\'s name')" name="child_middle_name" maxlength="100" :value="old('child_middle_name')" />
            <x-field :label="__('Grandfather\'s name or last name')" name="child_last_name" maxlength="100" required :value="old('child_last_name')" />
            <x-field :label="__('Date of birth')" name="date_of_birth" type="date" required :value="old('date_of_birth')" />
            <x-select :label="__('Gender')" name="gender" :placeholder="__('Prefer not to say')">
                <option value="Female" @selected(old('gender') === 'Female')>{{ __('Female') }}</option>
                <option value="Male" @selected(old('gender') === 'Male')>{{ __('Male') }}</option>
            </x-select>
            <x-field :label="__('Current or last school (optional)')" name="previous_school" maxlength="150" :value="old('previous_school')" />

            <p class="pt-2 text-sm font-semibold text-slate-900">{{ __('Parent or guardian') }}</p>
            <x-field :label="__('Full name')" name="guardian_name" maxlength="255" required :value="old('guardian_name')" />
            <x-field :label="__('Relationship to the child')" name="relationship" maxlength="50" required :value="old('relationship')" :hint="__('For example: Mother, Father, Aunt.')" />
            <x-field :label="__('Phone')" name="phone" type="tel" maxlength="32" required :value="old('phone')" :hint="__('The school will call this number. You also need it to check your application.')" />
            <x-field :label="__('Email (optional)')" name="email" type="email" maxlength="255" :value="old('email')" :hint="__('If you give one, we email you each step.')" />
            <x-textarea :label="__('Anything the school should know (optional)')" name="notes" rows="3" maxlength="1000" />

            <p class="text-xs text-slate-500">{{ __('The school uses these details only to decide on this application.') }}</p>
            <x-button class="w-full justify-center">{{ __('Send application') }}</x-button>
        </form>
        <p class="mt-5 text-center text-sm"><a href="{{ route('admissions.status', $school->slug) }}" class="text-indigo-700 hover:underline">{{ __('Already applied? Check your application') }}</a></p>
    @endif
</x-layouts.guest>
