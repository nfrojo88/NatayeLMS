<x-layouts.app :title="'Edit '.$student->fullName()">
    <form method="POST" action="{{ route('school.students.update', $student) }}" class="max-w-3xl">
        @csrf @method('PUT')
        <x-panel>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field label="Admission number" name="admission_number" :value="$student->admission_number" required />
                <x-field label="Admission date" name="admission_date" type="date" :value="$student->admission_date?->toDateString()" />
                <x-field label="Date of birth" name="date_of_birth" type="date" :value="$student->date_of_birth?->toDateString()" />
                <x-field label="First name" name="first_name" :value="$student->first_name" required />
                <x-field label="Middle name" name="middle_name" :value="$student->middle_name" />
                <x-field label="Last name" name="last_name" :value="$student->last_name" required />
                <x-field label="Gender" name="gender" :value="$student->gender" />
            </div>
            <div class="mt-6 flex items-center gap-4">
                <x-button>Save</x-button>
                <a href="{{ route('school.students.show', $student) }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
            </div>
        </x-panel>
    </form>
</x-layouts.app>
