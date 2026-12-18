<x-layouts.app :title="$set->title" :subtitle="$set->exam_level->label().' · '.$set->subject.' · '.$set->kind->label()">
    <p class="mb-4 text-sm"><a href="{{ route('academy.practice.index') }}" class="text-indigo-700 hover:underline">← {{ __('Exam practice') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel class="lg:col-span-2" :title="__('Before you start')">
            <ul class="space-y-1 text-sm text-slate-700">
                <li>{{ trans_choice('{1} :count question|[2,*] :count questions', $count) }}@if ($set->unit) · {{ $set->unit }}@endif @if ($set->year) · {{ $set->year }}@endif</li>
                @if ($set->kind->isTimed())
                    <li>{{ __('Time allowed: :count minutes. The clock keeps running if you leave the page, and the paper is handed in when time is up.', ['count' => $set->duration_minutes]) }}</li>
                    <li>{{ __('You see your score and every right answer when you hand in.') }}</li>
                @else
                    <li>{{ __('Answer one question at a time. You see the right answer and an explanation straight away.') }}</li>
                @endif
            </ul>
            @if ($set->instructions)
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $set->instructions }}</p>
            @endif
            <div class="mt-5">
                @if ($canOpen)
                    <form method="POST" action="{{ route('academy.practice.start', $set) }}">
                        @csrf
                        <x-button>{{ $attempts->contains(fn ($a) => ! $a->isFinished()) ? __('Carry on') : ($set->kind->isTimed() ? __('Start the exam') : __('Start practising')) }}</x-button>
                    </form>
                @else
                    <a href="{{ route('academy.subscribe') }}" class="btn btn-primary">{{ __('Subscribe to practise') }}</a>
                @endif
            </div>
        </x-panel>

        <x-panel :title="__('Your attempts')">
            @forelse ($attempts as $attempt)
                <p class="flex items-center justify-between border-b border-slate-100 py-2 text-sm last:border-0">
                    <span class="text-slate-600">{{ $currentSchool->local($attempt->started_at, 'M j, H:i') }}</span>
                    @if ($attempt->isFinished())
                        <a href="{{ route('academy.attempts.result', $attempt) }}" class="font-medium text-indigo-700 hover:underline">{{ $attempt->score }}/{{ $attempt->total }} · {{ $attempt->percent() }}%</a>
                    @else
                        <x-badge color="amber">{{ __('Not finished') }}</x-badge>
                    @endif
                </p>
            @empty
                <p class="text-sm text-slate-500">{{ __('You have not tried this yet.') }}</p>
            @endforelse
        </x-panel>
    </div>
</x-layouts.app>
