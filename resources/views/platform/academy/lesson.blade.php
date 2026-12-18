<x-layouts.app :title="$lesson->title" :subtitle="$lesson->course->title">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.courses.show', $lesson->course) }}" class="text-indigo-700 hover:underline">← {{ $lesson->course->title }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($lesson->embedUrl())
                <div class="aspect-video overflow-hidden rounded-xl bg-black">
                    <iframe src="{{ $lesson->embedUrl() }}" title="{{ $lesson->title }}" class="h-full w-full" loading="lazy"
                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
            @elseif ($streamUrl)
                <video controls preload="metadata" playsinline class="aspect-video w-full rounded-xl bg-black" src="{{ $streamUrl }}"></video>
            @endif
            @if (filled($lesson->body))
                <article class="rounded-xl border border-slate-200 bg-surface p-6 text-slate-800 [&_h1]:mb-3 [&_h1]:text-2xl [&_h1]:font-semibold [&_h2]:mb-2 [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-semibold [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-3 [&_ul]:list-disc">{{ $lesson->bodyHtml() }}</article>
            @endif
        </div>

        <div class="space-y-6">
            @error('lesson') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-panel :title="__('Lesson')">
                <form method="POST" action="{{ route('platform.academy.lessons.update', $lesson) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('platform.academy.lesson-fields', ['lesson' => $lesson])
                    <x-button>{{ __('Save lesson') }}</x-button>
                </form>
            </x-panel>
            <form method="POST" action="{{ route('platform.academy.lessons.destroy', $lesson) }}" data-confirm="{{ __('Delete this lesson?') }}">
                @csrf
                @method('DELETE')
                <x-button variant="danger" size="sm">{{ __('Delete lesson') }}</x-button>
            </form>
        </div>
    </div>
</x-layouts.app>
