{{-- Choose the exam and weekly goal. Optional $current (AcademyStudyPlan). --}}
<form method="POST" action="{{ route('academy.plan.save') }}" class="flex flex-wrap items-end gap-3">
    @csrf
    <x-select :label="__('My exam')" name="exam_level">
        @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
            <option value="{{ $level->value }}" @selected(old('exam_level', isset($current) ? $current->exam_level->value : 'grade_12') === $level->value)>{{ $level->label() }}</option>
        @endforeach
    </x-select>
    <x-field :label="__('Lessons and practice sets a week')" name="weekly_goal" type="number" min="{{ \App\Domains\Academy\StudyPlan::MIN_GOAL }}" max="{{ \App\Domains\Academy\StudyPlan::MAX_GOAL }}"
        :value="isset($current) ? $current->weekly_goal : \App\Domains\Academy\StudyPlan::DEFAULT_GOAL" class="w-28" required />
    <x-button>{{ isset($current) ? __('Save') : __('Start my plan') }}</x-button>
</form>
