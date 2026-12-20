@php
    use App\Domains\Assessments\Enums\QuestionType;
    use App\Domains\Assessments\Models\QuestionBankItem;
@endphp
{{-- One bank question: text, choices with the correct one, explanation and how students did. --}}
<p class="font-medium">{{ $item->question_text }}</p>
<p class="mt-0.5 text-xs text-slate-500">
    {{ collect([
        $showSubject ?? true ? $item->subject?->name : null,
        $item->grade?->name ?? __('Any grade'),
        $item->topic,
        $item->difficulty ? QuestionBankItem::difficultyLabel($item->difficulty) : null,
        $item->question_type->label(),
        trans_choice(':count pt|:count pts', (int) ceil((float) $item->points), ['count' => (float) $item->points]),
    ])->filter()->join(' · ') }}
</p>
@if ($item->question_type === QuestionType::MultipleChoice)
    <ul class="mt-1 text-sm text-slate-600">
        @foreach ($item->options() as $i => $option)
            <li>{{ chr(65 + $i) }}. {{ $option }} @if (($item->answer_key_json['correct'] ?? null) === $i) <x-badge color="green">{{ __('correct') }}</x-badge> @endif</li>
        @endforeach
    </ul>
@elseif ($item->question_type === QuestionType::TrueFalse)
    <p class="mt-1 text-sm text-slate-600">{{ __('Answer:') }} {{ ($item->answer_key_json['correct'] ?? false) ? __('True') : __('False') }}</p>
@else
    <p class="mt-1 text-sm text-slate-600">{{ __('Accepted:') }} {{ implode(' | ', $item->answer_key_json['accepted'] ?? []) ?: __('marked by hand') }}</p>
@endif
@if (filled($item->explanation))
    <p class="mt-1 text-sm text-slate-500">{{ __('Why') }}: {{ $item->explanation }}</p>
@endif
@php($stat = $stats->get($item->id))
<p class="mt-1 text-xs {{ ($stat['percent'] ?? 100) < 50 ? 'font-medium text-red-700' : 'text-slate-500' }}">
    @if (! $stat || $stat['quizzes'] === 0)
        {{ __('Not used in a quiz yet') }}
    @else
        {{ trans_choice('Used in :count quiz|Used in :count quizzes', $stat['quizzes'], ['count' => $stat['quizzes']]) }}
        @if ($stat['answered'] > 0)
            · {{ __(':correct of :answered answers correct (:percent%)', ['correct' => $stat['correct'], 'answered' => $stat['answered'], 'percent' => $stat['percent']]) }}
            @if ($stat['percent'] < 50) · {{ __('students find this hard') }} @endif
        @endif
    @endif
    @if ($item->author) · {{ __('by :name', ['name' => $item->author->name]) }} @endif
</p>
