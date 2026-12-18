{{-- Answer choices as radio buttons. $question, $name, optional $checked. --}}
<div class="mt-4 space-y-2">
    @foreach ($question->options as $i => $option)
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-surface p-3 text-sm hover:border-indigo-300 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
            <input type="radio" name="{{ $name }}" value="{{ $i }}" class="mt-0.5" @checked(isset($checked) && $checked === $i) @if (! empty($required)) required @endif>
            <span><span class="font-semibold">{{ \App\Domains\Academy\Models\AcademyQuestion::letter($i) }}.</span> {{ $option }}</span>
        </label>
    @endforeach
</div>
