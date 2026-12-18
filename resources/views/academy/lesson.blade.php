<x-layouts.app :title="$lesson->title">
    <p class="mb-6 text-sm text-slate-600">
        <a href="{{ route('academy.courses.show', $lesson->course) }}" class="text-indigo-700 hover:underline">← {{ $lesson->course->title }}</a>
        · {{ $lesson->course->exam_level->shortLabel() }} · {{ $lesson->course->subject }}
    </p>

    @if ($lesson->embedUrl())
        <div class="mb-6 aspect-video max-w-3xl overflow-hidden rounded-xl bg-black">
            <iframe src="{{ $lesson->embedUrl() }}" title="{{ $lesson->title }}" class="h-full w-full" loading="lazy"
                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        </div>
    @elseif ($streamUrl)
        <video controls preload="metadata" playsinline controlslist="nodownload" class="mb-6 aspect-video w-full max-w-3xl rounded-xl bg-black" src="{{ $streamUrl }}">
            {{ __('Your browser cannot play this video.') }}
        </video>
    @endif

    @if (filled($lesson->body))
        <article class="max-w-3xl rounded-xl border border-slate-200 bg-surface p-6 text-slate-800 [&_a]:text-indigo-700 [&_a]:underline [&_h1]:mb-3 [&_h1]:text-2xl [&_h1]:font-semibold [&_h2]:mb-2 [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:font-semibold [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-3 [&_ul]:list-disc">
            {{ $lesson->bodyHtml() }}
        </article>
    @endif

    <div class="mt-6 flex max-w-3xl flex-wrap items-center justify-between gap-3">
        <div>
            @if ($previous)
                <a href="{{ route('academy.lessons.show', $previous) }}" class="text-sm text-indigo-700 hover:underline">← {{ $previous->title }}</a>
            @endif
        </div>
        <div class="flex items-center gap-4">
            @if ($isDone)
                <span class="text-sm text-green-700">✓ {{ __('Completed') }}</span>
                @if ($next)
                    <a href="{{ route('academy.lessons.show', $next) }}" class="text-sm text-indigo-700 hover:underline">{{ $next->title }} →</a>
                @endif
            @else
                <form method="POST" action="{{ route('academy.lessons.done', $lesson) }}">
                    @csrf
                    <x-button>{{ $next ? __('Mark as complete and continue') : __('Mark as complete') }}</x-button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
