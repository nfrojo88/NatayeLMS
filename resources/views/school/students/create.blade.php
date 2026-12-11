<x-layouts.app title="Admit a student">
    <form method="POST" action="{{ route('school.students.store') }}" class="max-w-3xl space-y-6">
        @csrf
        <x-panel title="Student">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field label="Admission number" name="admission_number" required />
                <x-field label="Admission date" name="admission_date" type="date" :value="now()->toDateString()" />
                <x-field label="Date of birth" name="date_of_birth" type="date" />
                <x-field label="First name" name="first_name" required />
                <x-field label="Middle name" name="middle_name" />
                <x-field label="Last name" name="last_name" required />
                <x-field label="Gender (if your school records it)" name="gender" />
                <x-field label="Student email (optional, for their own login)" name="student_email" type="email" class="sm:col-span-2" />
            </div>
        </x-panel>

        <x-panel title="Class placement">
            @if ($sections->isEmpty())
                <p class="text-sm text-slate-500">Set a current academic year with sections to place the student now. You can enroll them later from their profile.</p>
            @else
                <x-select label="Section ({{ $sections->first()->academicYear->name }})" name="section_id" placeholder="Not now">
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected(old('section_id') == $section->id)>{{ $section->label() }}</option>
                    @endforeach
                </x-select>
            @endif
        </x-panel>

        <x-panel title="Guardian">
            <p class="mb-4 text-sm text-slate-500">Optional now. The link must be verified before the guardian can use the parent portal.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Full name" name="guardian_name" />
                <x-field label="Relationship" name="guardian_relationship" placeholder="Mother, Father, Aunt…" />
                <x-field label="Phone" name="guardian_phone" />
                <x-field label="Email" name="guardian_email" type="email" />
            </div>
        </x-panel>

        <x-button>Admit student</x-button>
    </form>
</x-layouts.app>
