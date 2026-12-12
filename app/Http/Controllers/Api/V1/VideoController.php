<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Video\Actions\RecordWatchProgress;
use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\VideoController as WebVideoController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The school video library for the mobile app. Published videos only;
 * adding and moderating videos stays on the web.
 */
class VideoController extends Controller
{
    /**
     * @return array<string, mixed>
     */
    public static function present(Video $video, ?VideoWatchProgress $progress = null): array
    {
        return [
            'id' => $video->id,
            'title' => $video->title,
            'description' => $video->description,
            'provider' => $video->video_provider->value,
            'youtube_id' => $video->video_provider === VideoProvider::YouTube ? $video->provider_video_id : null,
            'embed_url' => $video->embedUrl(),
            'stream_url' => $video->video_provider === VideoProvider::Upload ? route('api.v1.videos.stream', $video) : null,
            'duration_seconds' => $video->duration_seconds,
            'language_code' => $video->language_code,
            'subject' => $video->metadata?->subject?->name,
            'grade' => $video->metadata?->grade?->name,
            'topic' => $video->metadata?->topic,
            'progress' => $progress ? ['position' => $progress->last_position_seconds, 'completed' => $progress->completed] : null,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'integer'],
            'grade' => ['nullable', 'integer'],
        ]);
        $like = fn (string $term) => '%'.addcslashes($term, '%_\\').'%';

        $videos = WebVideoController::libraryQuery($request->user())
            ->where('status', VideoStatus::Published)
            ->with(['metadata.subject', 'metadata.grade'])
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', $like($term))
                ->orWhereHas('metadata', fn (Builder $m) => $m->where('topic', 'like', $like($term)))))
            ->when($filters['subject'] ?? null, fn (Builder $q, int $id) => $q->whereHas('metadata', fn (Builder $m) => $m->where('subject_id', $id)))
            ->when($filters['grade'] ?? null, fn (Builder $q, int $id) => $q->whereHas('metadata', fn (Builder $m) => $m->where('grade_id', $id)))
            ->latest()
            ->paginate(24);

        $progress = VideoWatchProgress::where('user_id', $request->user()->id)->whereIn('video_id', $videos->pluck('id'))->get()->keyBy('video_id');

        return response()->json([
            'data' => $videos->getCollection()->map(fn (Video $v) => self::present($v, $progress->get($v->id)))->values(),
            'meta' => ['current_page' => $videos->currentPage(), 'last_page' => $videos->lastPage(), 'total' => $videos->total()],
        ]);
    }

    public function show(Request $request, Video $video): JsonResponse
    {
        $this->ensureWatchable($video);

        return response()->json(['data' => self::present(
            $video->load(['metadata.subject', 'metadata.grade']),
            VideoWatchProgress::where('video_id', $video->id)->where('user_id', $request->user()->id)->first(),
        )]);
    }

    public function stream(Video $video): BinaryFileResponse
    {
        $this->ensureWatchable($video);
        abort_if($video->storage_key === null, 404);

        $disk = Storage::disk(Video::DISK);
        abort_unless($disk->exists($video->storage_key), 404);

        return response()->file($disk->path($video->storage_key), [
            'Content-Type' => $video->mime_type ?? 'video/mp4',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function progress(Request $request, Video $video, RecordWatchProgress $record): JsonResponse
    {
        $this->ensureWatchable($video);

        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $progress = $record->handle($video, $request->user(), $data['position'], $data['duration'] ?? null, (bool) ($data['completed'] ?? false));

        return response()->json(['data' => ['position' => $progress->last_position_seconds, 'completed' => $progress->completed]]);
    }

    private function ensureWatchable(Video $video): void
    {
        $this->authorize('view', $video);
        abort_unless($video->isPublished(), 404);
    }
}
