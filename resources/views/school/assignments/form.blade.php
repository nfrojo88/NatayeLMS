<x-layouts.app :title="$assignment->exists ? __('Edit assignment') : __('New assignment')">
    <p class="mb-4 text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->label() }}</a></p>

    <x-panel class="max-w-3xl">
        <form method="POST" action="{{ $assignment->exists ? route('school.assignments.update', $assignment) : route('school.classes.assignments.store', $offering) }}" class="space-y-4">
            @csrf
            @if ($assignment->exists) @method('PUT') @endif

            <x-field :label="__('Title')" name="title" :value="$assignment->title" maxlength="255" required />
            <x-textarea :label="__('Instructions')" name="instructions" :value="$assignment->instructions" rows="6" :hint="__('Plain text. Students see this before they submit.')" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('Available from (optional)')" name="available_at" type="datetime-local" :value="$school->local($assignment->available_at, 'Y-m-d\TH:i')" />
                <x-field :label="__('Due (optional)')" name="due_at" type="datetime-local" :value="$school->local($assignment->due_at, 'Y-m-d\TH:i')" />
                <x-field :label="__('Maximum score')" name="max_score" type="number" step="0.5" min="1" :value="$assignment->max_score" required />
                <x-field :label="__('Attempts allowed')" name="max_attempts" type="number" min="1" max="10" :value="$assignment->max_attempts ?? 1" required />
            </div>

            <x-select :label="__('Students submit')" name="submission_type" required>
                @foreach (\App\Domains\Assignments\Enums\SubmissionType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('submission_type', $assignment->submission_type?->value) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </x-select>

            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="allow_late" value="0">
                <input type="checkbox" name="allow_late" value="1" @checked(old('allow_late', $assignment->allow_late ?? true))>
                {{ __('Accept late submissions (marked as late)') }}
            </label>

            <fieldset>
                <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Only for these students') }} <span class="font-normal text-slate-500">{{ __('(leave empty for the whole class)') }}</span></legend>
                <div class="grid max-h-56 gap-1 overflow-y-auto rounded-md border border-slate-200 p-3 text-sm sm:grid-cols-2">
                    @forelse ($roster as $student)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" @checked(in_array($student->id, old('student_ids', $selected)))>
                            {{ $student->fullName() }}
                        </label>
                    @empty
                        <p class="text-slate-500">{{ __('No students are enrolled in this class.') }}</p>
                    @endforelse
                </div>
                @error('student_ids') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </fieldset>

            <x-button>{{ $assignment->exists ? __('Save changes') : __('Save draft') }}</x-button>
        </form>
    </x-panel>
</x-layouts.app>
