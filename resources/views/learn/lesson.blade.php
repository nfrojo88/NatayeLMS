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
            @else
                <form method="POST" action="{{ route('learn.lessons.complete', $lesson) }}">
                    @csrf
                    <x-button>{{ $next ? __('Mark as complete and continue') : __('Mark as complete') }}</x-button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
