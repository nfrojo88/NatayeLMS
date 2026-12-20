<x-layouts.app :title="$lesson->title">
    <p class="mb-6 text-sm text-slate-600">
        <a href="{{ route('learn.courses.show', $course) }}" class="text-indigo-700 hover:underline">← {{ $course->title }}</a>
        · {{ $lesson->module->title }} · {{ __('lesson :position of :total', ['position' => $position, 'total' => $total]) }}
        @if ($lesson->estimated_minutes) · {{ __('about :count min', ['count' => $lesson->estimated_minutes]) }} @endif
    </p>

    @if ($lesson->video)
        <div class="mb-6 max-w-3xl">
            @include('school.videos._player', ['video' => $lesson->video, 'progress' => $videoProgress])
        </div>
    @endif

    <article class="max-w-3xl rounded-xl border border-slate-200 bg-surface p-6 text-slate-800 [&_a]:text-indigo-700 [&_a]:underline [&_h1]:mb-3 [&_h1]:text-2xl [&_h1]:font-semibold [&_h2]:mb-2 [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:font-semibold [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-3 [&_ul]:list-disc">
        @if (filled($lesson->content_body))
            {{ $lesson->bodyHtml() }}
        @endif
        @if ($lesson->external_url)
            <p><a href="{{ $lesson->external_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ __('Open the lesson link') }} ↗</a></p>
        @endif
    </article>

    @if ($lesson->resources->isNotEmpty())
        <x-panel :title="__('Files')" class="mt-6 max-w-3xl">
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($lesson->resources as $resource)
                    <li class="flex items-center justify-between py-2">
                        <a href="{{ \App\Http\Controllers\School\Learning\ResourceController::url($resource) }}" class="text-indigo-700 hover:underline">{{ $resource->title }}</a>
                        <span class="text-xs text-slate-500">{{ $resource->humanSize() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @if ($lesson->questions->isNotEmpty())
        @php($passed = \App\Domains\Learning\LessonCheck::passed($check))
        <x-panel id="check" :title="__('Check your understanding')" class="mt-6 max-w-3xl scroll-mt-6"
                 :description="__(':count questions · get :percent% to complete the lesson · you can try as often as you like', ['count' => $lesson->questions->count(), 'percent' => \App\Domains\Learning\LessonCheck::PASS_PERCENT])">
            @if ($check && ! $retry)
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <span class="text-2xl font-semibold {{ $check->percent() >= \App\Domains\Learning\LessonCheck::PASS_PERCENT ? 'text-green-700' : 'text-amber-700' }}">{{ $check->score }} / {{ $check->total }}</span>
                    <span class="text-sm text-slate-600">{{ trans_choice('{1} Best :percent% · tried once|[2,*] Best :percent% · tried :count times', $check->attempts, ['percent' => $check->bestPercent()]) }}</span>
                    @if ($passed)<x-badge color="green">{{ __('Passed') }}</x-badge>@endif
                </div>
                <ol class="space-y-3 text-sm">
                    @foreach ($lesson->questions as $question)
                        @php($chosen = $check->chosen($question->id))
                        @php($right = $chosen === $question->correct_option)
                        <li class="rounded-lg border p-3 {{ $right ? 'border-green-200 bg-green-50/50' : 'border-red-200 bg-red-50/40' }}">
                            <p class="font-medium">{{ $loop->iteration }}. {{ $question->question_text }}</p>
                            <p class="mt-1">{{ $right ? '✓' : '✗' }} {{ __('Your answer') }}: {{ $chosen !== null ? ($question->options()[$chosen] ?? '—') : __('No answer') }}</p>
                            @unless ($right)
                                <p class="text-green-800">{{ __('Correct answer') }}: {{ $question->correctText() }}</p>
                            @endunless
                            @if (filled($question->explanation))
                                <p class="mt-1 text-slate-700"><span class="font-medium">{{ __('Why') }}:</span> {{ $question->explanation }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
                <a href="{{ route('learn.lessons.show', ['lesson' => $lesson, 'retry' => 1]) }}#check" class="mt-4 inline-block text-sm font-medium text-indigo-700 hover:underline">{{ __('Try again') }}</a>
            @else
                <form method="POST" action="{{ route('learn.lessons.check', $lesson) }}" class="space-y-4">
                    @csrf
                    @foreach ($lesson->questions as $question)
                        <fieldset>
                            <legend class="mb-2 font-medium">{{ $loop->iteration }}. {{ $question->question_text }}</legend>
                            @foreach ($question->options() as $i => $option)
                                <label class="mb-1 flex items-center gap-2 rounded-lg px-2 py-1 text-sm hover:bg-slate-50"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}"> {{ $option }}</label>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <x-button>{{ __('Check my answers') }}</x-button>
                </form>
            @endif
        </x-panel>
    @endif

    <div class="mt-6 flex max-w-3xl flex-wrap items-center justify-between gap-3">
        <div>
            @if ($previous)
                <a href="{{ route('learn.lessons.show', $previous) }}" class="text-sm text-indigo-700 hover:underline">← {{ $previous->title }}</a>
            @endif
        </div>
        <div class="flex items-center gap-4">
            @if ($progress->isCompleted())
                <span class="text-sm text-green-700">{{ __('Completed :when', ['when' => $progress->completed_at->diffForHumans()]) }}</span>
                @if ($next)
                    <a href="{{ route('learn.lessons.show', $next) }}" class="text-sm text-indigo-700 hover:underline">{{ $next->title }} →</a>
                @endif
            @elseif ($lesson->questions->isNotEmpty())
                <a href="#check" class="text-sm text-slate-600 hover:underline">{{ __('Pass the check above to complete this lesson') }}</a>
            @else
                <form method="POST" action="{{ route('learn.lessons.complete', $lesson) }}">
                    @csrf
                    <x-button>{{ $next ? __('Mark as complete and continue') : __('Mark as complete') }}</x-button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
