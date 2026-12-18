@php($options = old('options', $question?->options ?? []))
<x-textarea :label="__('Question')" name="body" rows="3" maxlength="5000" :value="$question?->body" required :hint="__('Markdown works, for example **bold**.')" />
<fieldset class="space-y-2">
    <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Answers: tick the right one') }}</legend>
    @foreach (\App\Domains\Academy\Models\AcademyQuestion::LETTERS as $i => $letter)
        <div class="flex items-center gap-2">
            <input type="radio" name="correct_option" value="{{ $i }}" aria-label="{{ __('Answer :letter is right', ['letter' => $letter]) }}" @checked((int) old('correct_option', $question?->correct_option ?? -1) === $i)>
            <span class="w-5 text-sm font-semibold">{{ $letter }}.</span>
            <input name="options[{{ $i }}]" value="{{ $options[$i] ?? '' }}" maxlength="500" class="input" aria-label="{{ __('Answer :letter', ['letter' => $letter]) }}" @if ($i < 2) required @endif>
        </div>
    @endforeach
    @error('options') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
    @error('correct_option') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
</fieldset>
<x-textarea :label="__('Explanation (optional)')" name="explanation" rows="3" maxlength="5000" :value="$question?->explanation" :hint="__('Shown after the student answers.')" />
