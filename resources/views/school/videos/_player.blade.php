{{-- Plays a library video. $video, optional $progress (VideoWatchProgress). --}}
@if (! $video->isPublished() && ! Gate::allows('manage', $video))
    <div class="rounded-xl border border-dashed border-slate-300 bg-surface px-6 py-10 text-center text-sm text-slate-600">{{ __('This video is not available right now.') }}</div>
@elseif ($video->video_provider === \App\Domains\Video\Enums\VideoProvider::YouTube)
    <div class="aspect-video overflow-hidden rounded-xl bg-black">
        <iframe src="{{ $video->embedUrl() }}" title="{{ $video->title }}" class="h-full w-full" loading="lazy"
            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    </div>
@else
    <video controls preload="metadata" playsinline class="aspect-video w-full rounded-xl bg-black"
        src="{{ \App\Http\Controllers\School\VideoController::streamUrl($video) }}"
        data-video-progress="{{ route('school.videos.progress', $video) }}"
        data-csrf="{{ csrf_token() }}"
        data-start="{{ ($progress && ! $progress->completed) ? $progress->last_position_seconds : 0 }}">
        {{ __('Your browser cannot play this video.') }}
    </video>
@endif
