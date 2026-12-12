<x-layouts.app :title="__('Edit :name', ['name' => $student->fullName()])">
    <form method="POST" action="{{ route('school.students.update', $student) }}" class="max-w-3xl">
        @csrf @method('PUT')
        <x-panel>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field :label="__('Admission number')" name="admission_number" :value="$student->admission_number" required />
                <x-field :label="__('Admission date')" name="admission_date" type="date" :value="$student->admission_date?->toDateString()" />
                <x-field :label="__('Date of birth')" name="date_of_birth" type="date" :value="$student->date_of_birth?->toDateString()" />
                <x-field :label="__('First name')" name="first_name" :value="$student->first_name" required />
                <x-field :label="__('Middle name')" name="middle_name" :value="$student->middle_name" />
                <x-field :label="__('Last name')" name="last_name" :value="$student->last_name" required />
                <x-field :label="__('Gender')" name="gender" :value="$student->gender" />
                @if ($campuses->isNotEmpty())
                    <x-select :label="__('Campus')" name="campus_id" :placeholder="__('Not set')">
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected(old('campus_id', $student->campus_id) == $campus->id)>{{ $campus->name }}</option>
                        @endforeach
                    </x-select>
                @endif
            </div>
            <div class="mt-6 flex items-center gap-4">
                <x-button>{{ __('Save') }}</x-button>
                <a href="{{ route('school.students.show', $student) }}" class="text-sm text-slate-600 hover:underline">{{ __('Cancel') }}</a>
            </div>
        </x-panel>
    </form>

    <x-panel :title="__('Photo')" class="mt-6 max-w-3xl">
        <div class="flex flex-wrap items-start gap-6">
            @include('school.students._photo', ['student' => $student, 'size' => 'h-28 w-28'])
            <div class="space-y-3">
                <form method="POST" action="{{ route('school.students.photo.store', $student) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-field :label="__('New photo')" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required />
                    <p class="text-xs text-slate-500">{{ __('JPG, PNG or WebP, up to :size MB. Hidden data such as location is removed. Only staff, the student and verified guardians can see it.', ['size' => \App\Domains\Media\StoreImage::MAX_KILOBYTES / 1024]) }}</p>
                    <x-button>{{ __('Upload photo') }}</x-button>
                </form>
                @if ($student->photo_path)
                    <form method="POST" action="{{ route('school.students.photo.destroy', $student) }}">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-700 hover:underline">{{ __('Remove photo') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </x-panel>
</x-layouts.app>
