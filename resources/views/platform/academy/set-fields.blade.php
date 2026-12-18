<x-select :label="__('Type')" name="kind" required>
    @foreach (\App\Domains\Academy\Enums\SetKind::cases() as $kind)
        <option value="{{ $kind->value }}" @selected(old('kind', $set?->kind?->value) === $kind->value)>{{ $kind->label() }}</option>
    @endforeach
</x-select>
<x-select :label="__('Exam')" name="exam_level" required>
    @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
        <option value="{{ $level->value }}" @selected(old('exam_level', $set?->exam_level?->value) === $level->value)>{{ $level->label() }}</option>
    @endforeach
</x-select>
<x-field :label="__('Subject')" name="subject" :value="$set?->subject" required maxlength="60" />
<x-field :label="__('Title')" name="title" :value="$set?->title" required maxlength="150" />
<x-field :label="__('Unit or topic (optional)')" name="unit" :value="$set?->unit" maxlength="100" :hint="__('For topic practice, for example: Unit 3 · Logarithms.')" />
<x-field :label="__('Year (past papers)')" name="year" :value="$set?->year" maxlength="20" :hint="__('For example: 2015 E.C.')" />
<x-field :label="__('Time limit in minutes (mock exams and past papers)')" name="duration_minutes" type="number" min="1" max="600" :value="$set?->duration_minutes" />
<x-textarea :label="__('Instructions (optional)')" name="instructions" rows="3" maxlength="2000" :value="$set?->instructions" />
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $set?->is_free))>
    {{ __('Free to try (no subscription needed)') }}
</label>
