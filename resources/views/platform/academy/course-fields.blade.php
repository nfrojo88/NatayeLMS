<x-field :label="__('Title')" name="title" :value="old('title', $course?->title)" required maxlength="150" />
<x-select :label="__('Exam')" name="exam_level" required>
    @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
        <option value="{{ $level->value }}" @selected(old('exam_level', $course?->exam_level?->value) === $level->value)>{{ $level->label() }}</option>
    @endforeach
</x-select>
<x-field :label="__('Subject')" name="subject" :value="old('subject', $course?->subject)" required maxlength="60" :hint="__('For example: Mathematics, Biology, English.')" />
<x-select :label="__('Language')" name="language_code" required>
    <option value="en" @selected(old('language_code', $course?->language_code) === 'en')>English</option>
    <option value="am" @selected(old('language_code', $course?->language_code) === 'am')>አማርኛ</option>
</x-select>
<x-textarea :label="__('Description (optional)')" name="description" rows="3" maxlength="2000" :value="$course?->description" />
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $course?->is_free))>
    {{ __('Free for everyone (no subscription needed)') }}
</label>
