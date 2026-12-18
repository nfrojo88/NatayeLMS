{{-- One answered question with the right answer marked. $question, $chosen (nullable). --}}
<div class="text-slate-900 [&_p]:mb-2">{{ $question->bodyHtml() }}</div>
<ul class="mt-3 space-y-1.5 text-sm">
    @foreach ($question->options as $i => $option)
        <li @class([
            'flex items-start gap-2 rounded-lg border px-3 py-2',
            'border-green-300 bg-green-50 text-green-900' => $i === $question->correct_option,
            'border-red-300 bg-red-50 text-red-900' => $i === $chosen && $i !== $question->correct_option,
            'border-slate-200' => $i !== $question->correct_option && $i !== $chosen,
        ])>
            <span class="font-semibold">{{ \App\Domains\Academy\Models\AcademyQuestion::letter($i) }}.</span>
            <span class="flex-1">{{ $option }}</span>
            @if ($i === $question->correct_option) <span class="text-xs font-semibold">✓ {{ __('Right answer') }}</span>
            @elseif ($i === $chosen) <span class="text-xs font-semibold">{{ __('Your answer') }}</span> @endif
        </li>
    @endforeach
</ul>
@if ($chosen === null)
    <p class="mt-2 text-sm text-amber-800">{{ __('Not answered.') }}</p>
@endif
@if ($question->explanation)
    <div class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700 [&_p]:mb-1"><span class="font-semibold">{{ __('Explanation') }}:</span> {{ $question->explanationHtml() }}</div>
@endif
