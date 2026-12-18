<x-layouts.app :title="__('Exam practice')" :subtitle="__('Practise by topic, sit timed mock exams and past national exam papers, and see the right answers with explanations.')">
    @include('academy._status')
    <p class="-mt-3 mb-5 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('academy.progress') }}" class="font-medium text-indigo-700 hover:underline">{{ __('Academy progress') }} →</a>
        <a href="{{ route('academy.mistakes') }}" class="font-medium text-indigo-700 hover:underline">{{ __('My mistakes') }} →</a>
    </p>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <x-select :label="__('Exam')" name="level" :placeholder="__('All exams')" data-auto-submit>
            @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
                <option value="{{ $level->value }}" @selected(($filters['level'] ?? null) === $level->value)>{{ $level->label() }}</option>
            @endforeach
        </x-select>
        <x-select :label="__('Type')" name="kind" :placeholder="__('All types')" data-auto-submit>
            @foreach (\App\Domains\Academy\Enums\SetKind::cases() as $kind)
                <option value="{{ $kind->value }}" @selected(($filters['kind'] ?? null) === $kind->value)>{{ $kind->label() }}</option>
            @endforeach
        </x-select>
        <x-select :label="__('Subject')" name="subject" :placeholder="__('All subjects')" data-auto-submit>
            @foreach ($subjects as $subject)
                <option value="{{ $subject }}" @selected(($filters['subject'] ?? null) === $subject)>{{ $subject }}</option>
            @endforeach
        </x-select>
        <noscript><x-button variant="secondary">{{ __('Show') }}</x-button></noscript>
    </form>

    @if ($groups->isEmpty())
        <x-empty-state icon="check-badge" :title="__('No practice questions here yet')">{{ __('Nataye is preparing more questions. Check again soon.') }}</x-empty-state>
    @endif

    @foreach (\App\Domains\Academy\Enums\SetKind::cases() as $kind)
        @continue(! $groups->has($kind->value))
        <section class="mb-8">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $kind->label() }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($groups[$kind->value] as $set)
                    <a href="{{ route('academy.practice.show', $set) }}" class="card block p-4 text-sm hover:border-indigo-300">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge color="indigo">{{ $set->exam_level->shortLabel() }}</x-badge>
                            <x-badge>{{ $set->subject }}</x-badge>
                            @if ($set->is_free) <x-badge color="green">{{ __('Free to try') }}</x-badge> @endif
                        </div>
                        <p class="mt-2 font-semibold text-slate-900">{{ $set->title }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ collect([$set->unit, $set->year, trans_choice('{1} :count question|[2,*] :count questions', $set->questions_count), $set->duration_minutes ? __(':count min', ['count' => $set->duration_minutes]) : null])->filter()->join(' · ') }}
                        </p>
                        @if ($best->has($set->id))
                            <p class="mt-2 text-xs font-medium text-green-700">{{ __('Your best: :percent%', ['percent' => $best[$set->id]]) }}</p>
                        @elseif (! $hasAccess && ! $set->is_free)
                            <p class="mt-2 text-xs text-slate-500">🔒 {{ __('Subscribers') }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</x-layouts.app>
