<x-layouts.app :title="__('Nataye Academy')" :subtitle="__('Courses and videos from Nataye to prepare for the Grade 6, Grade 8 and Grade 12 national exams.')">
    @include('academy._status')

    @if ($isStudent)
        <section class="mb-6">
            @if ($plan)
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('My study plan') }}</h2>
                    <a href="{{ route('academy.progress') }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ __('Academy progress') }} →</a>
                </div>
                @include('academy._plan', ['plan' => $plan])
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer text-slate-600">{{ __('Change my exam or goal') }}</summary>
                    <div class="mt-3">@include('academy._plan-form', ['current' => $plan['plan']])</div>
                </details>
            @else
                <x-panel :title="__('Make a study plan')" :description="__('Choose your exam and a weekly goal. We count down the days and suggest what to study next.')">
                    @include('academy._plan-form')
                </x-panel>
            @endif
        </section>
    @endif

    <div class="mb-5 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('academy.index', array_filter(['subject' => $filters['subject'] ?? null])) }}" @class(['rounded-full px-3 py-1', 'bg-indigo-600 text-white' => empty($filters['level']), 'bg-surface border border-slate-200 text-slate-700' => ! empty($filters['level'])])>{{ __('All exams') }}</a>
        @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
            <a href="{{ route('academy.index', array_filter(['level' => $level->value, 'subject' => $filters['subject'] ?? null])) }}" @class(['rounded-full px-3 py-1', 'bg-indigo-600 text-white' => ($filters['level'] ?? null) === $level->value, 'bg-surface border border-slate-200 text-slate-700' => ($filters['level'] ?? null) !== $level->value])>{{ $level->label() }}</a>
        @endforeach
        @if ($subjects->count() > 1)
            <form method="GET" class="ml-auto">
                @if (! empty($filters['level'])) <input type="hidden" name="level" value="{{ $filters['level'] }}"> @endif
                <select name="subject" class="input py-1 text-sm" aria-label="{{ __('Subject') }}" data-auto-submit>
                    <option value="">{{ __('All subjects') }}</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject }}" @selected(($filters['subject'] ?? null) === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-secondary btn-sm">{{ __('Show') }}</button></noscript>
            </form>
        @endif
    </div>

    @if ($courses->isEmpty())
        <x-empty-state icon="trophy" :title="__('No courses here yet')">{{ __('Nataye is preparing more courses. Check again soon.') }}</x-empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($courses as $course)
                @php($percent = $course->lessons_count ? (int) round(($done[$course->id] ?? 0) * 100 / $course->lessons_count) : 0)
                <a href="{{ route('academy.courses.show', $course) }}" class="card block p-5 hover:border-indigo-300">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge color="indigo">{{ $course->exam_level->shortLabel() }}</x-badge>
                        <x-badge>{{ $course->subject }}</x-badge>
                        @if ($course->is_free) <x-badge color="green">{{ __('Free to watch') }}</x-badge> @endif
                    </div>
                    <h2 class="mt-3 font-semibold text-slate-900">{{ $course->title }}</h2>
                    @if ($course->description)
                        <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $course->description }}</p>
                    @endif
                    <div class="mt-4">@include('learn._progress', ['percent' => $percent])</div>
                    <p class="mt-2 text-xs text-slate-500">{{ __(':done of :total lessons completed', ['done' => $done[$course->id] ?? 0, 'total' => $course->lessons_count]) }}</p>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>
