<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Subject;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Video\Actions\ModerateVideo;
use App\Domains\Video\Actions\RecordWatchProgress;
use App\Domains\Video\Actions\SaveVideo;
use App\Domains\Video\Enums\ReportReason;
use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Enums\VideoVisibility;
use App\Domains\Video\Models\Video;
use App\Domains\Video\Models\VideoReport;
use App\Domains\Video\Models\VideoWatchProgress;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * EduTube: the school's own video library (Blueprint §7.3). Students see
 * published "whole school" videos here and "lessons only" videos inside
 * their lessons. Teachers add videos; moderators review reports.
 */
class VideoController extends Controller
{
    public const LINK_MINUTES = 240;

    public static function streamUrl(Video $video): string
    {
        return URL::temporarySignedRoute('school.videos.stream', now()->addMinutes(self::LINK_MINUTES), ['video' => $video->id]);
    }

    /**
     * Videos the user may see in the library list.
     *
     * @return Builder<Video>
     */
    public static function libraryQuery(User $user): Builder
    {
        $query = Video::query();

        if (Gate::forUser($user)->allows('videos.moderate')) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('status', VideoStatus::Published)
                ->when(! Gate::forUser($user)->allows('videos.manage'), fn (Builder $q) => $q->where('visibility', VideoVisibility::School));

            if (Gate::forUser($user)->allows('videos.manage')) {
                $q->orWhere('created_by_user_id', $user->id);
            }
        });
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'integer'],
            'grade' => ['nullable', 'integer'],
            'mine' => ['nullable', 'boolean'],
        ]);

        $videos = self::libraryQuery($request->user())
            ->with(['metadata.subject', 'metadata.grade'])
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('description', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('metadata', fn (Builder $m) => $m->where('topic', 'like', '%'.addcslashes($term, '%_\\').'%'))))
            ->when($filters['subject'] ?? null, fn (Builder $q, int $id) => $q->whereHas('metadata', fn (Builder $m) => $m->where('subject_id', $id)))
            ->when($filters['grade'] ?? null, fn (Builder $q, int $id) => $q->whereHas('metadata', fn (Builder $m) => $m->where('grade_id', $id)))
            ->when($request->boolean('mine'), fn (Builder $q) => $q->where('created_by_user_id', $request->user()->id))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $watched = VideoWatchProgress::where('user_id', $request->user()->id)
            ->whereIn('video_id', $videos->pluck('id'))
            ->get()
            ->keyBy('video_id');

        return view('school.videos.index', [
            'videos' => $videos,
            'watched' => $watched,
            'filters' => $filters,
            'subjects' => Subject::orderBy('name')->get(),
            'grades' => Grade::orderBy('sequence')->get(),
            'openReports' => Gate::allows('videos.moderate') ? VideoReport::where('status', VideoReport::OPEN)->count() : 0,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('videos.manage');

        return view('school.videos.form', $this->formData(new Video));
    }

    public function store(Request $request, SaveVideo $save): RedirectResponse
    {
        Gate::authorize('videos.manage');

        $video = $save->handle($this->validated($request), $request->file('file'));

        return redirect()->route('school.videos.show', $video)->with('status', __('Video saved as a draft. Watch it once, then publish it.'));
    }

    public function show(Request $request, Video $video): View
    {
        $this->authorize('view', $video);

        return view('school.videos.show', [
            'video' => $video->load(['metadata.subject', 'metadata.grade', 'creator', 'lessons.module.course']),
            'progress' => VideoWatchProgress::where('video_id', $video->id)->where('user_id', $request->user()->id)->first(),
            'reports' => Gate::allows('moderate', $video) ? $video->reports()->with('reporter')->latest()->get() : collect(),
            'myOpenReport' => VideoReport::where('video_id', $video->id)
                ->where('reported_by_user_id', $request->user()->id)
                ->where('status', VideoReport::OPEN)
                ->exists(),
        ]);
    }

    public function edit(Video $video): View
    {
        $this->authorize('manage', $video);

        return view('school.videos.form', $this->formData($video->load('metadata')));
    }

    public function update(Request $request, Video $video, SaveVideo $save): RedirectResponse
    {
        $this->authorize('manage', $video);

        $save->handle($this->validated($request, $video), $request->file('file'), $video);

        return redirect()->route('school.videos.show', $video)->with('status', __('Video saved.'));
    }

    public function destroy(Video $video, SaveVideo $save): RedirectResponse
    {
        $this->authorize('manage', $video);

        $save->delete($video);

        return redirect()->route('school.videos.index')->with('status', __('Video removed.'));
    }

    public function publish(Request $request, Video $video, ModerateVideo $moderate): RedirectResponse
    {
        $this->authorize('manage', $video);

        $publish = $request->boolean('publish');
        $moderate->publish($video, $publish);

        return back()->with('status', $publish ? 'Video published.' : 'Video moved back to draft.');
    }

    public function report(Request $request, Video $video, ModerateVideo $moderate): RedirectResponse
    {
        $this->authorize('view', $video);

        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $moderate->report($video, $request->user(), ReportReason::from($data['reason']), $data['details'] ?? null);

        return back()->with('status', __('Thank you. A moderator will review this video.'));
    }

    public function progress(Request $request, Video $video, RecordWatchProgress $record): JsonResponse
    {
        $this->authorize('view', $video);
        abort_unless($video->isPublished() || Gate::allows('manage', $video), 404);

        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $progress = $record->handle($video, $request->user(), $data['position'], $data['duration'] ?? null, (bool) ($data['completed'] ?? false));

        return response()->json(['position' => $progress->last_position_seconds, 'completed' => $progress->completed]);
    }

    /**
     * The uploaded file, with byte-range support so players can seek.
     */
    public function stream(Request $request, Video $video): BinaryFileResponse
    {
        $this->authorize('view', $video);
        abort_if($video->storage_key === null, 404);

        $disk = Storage::disk(Video::DISK);
        abort_unless($disk->exists($video->storage_key), 404);

        return response()->file($disk->path($video->storage_key), [
            'Content-Type' => $video->mime_type ?? 'video/mp4',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function moderation(): View
    {
        Gate::authorize('videos.moderate');

        return view('school.videos.moderation', [
            'reports' => VideoReport::where('status', VideoReport::OPEN)->with(['video', 'reporter'])->oldest()->get()->groupBy('video_id'),
            'blocked' => Video::where('status', VideoStatus::Blocked)->with('creator')->latest('updated_at')->get(),
        ]);
    }

    public function block(Request $request, Video $video, ModerateVideo $moderate): RedirectResponse
    {
        $this->authorize('moderate', $video);

        $data = $request->validate(['blocked_reason' => ['required', 'string', 'max:500']]);
        $moderate->block($video, $request->user(), $data['blocked_reason']);

        return back()->with('status', __('Video blocked. It is hidden from the library and lessons.'));
    }

    public function restore(Video $video, ModerateVideo $moderate): RedirectResponse
    {
        $this->authorize('moderate', $video);

        $moderate->restore($video);

        return back()->with('status', __('Video restored.'));
    }

    public function dismiss(Request $request, VideoReport $report, ModerateVideo $moderate): RedirectResponse
    {
        Gate::authorize('videos.moderate');

        $data = $request->validate(['resolution_note' => ['nullable', 'string', 'max:255']]);
        $moderate->dismiss($report, $request->user(), $data['resolution_note'] ?? null);

        return back()->with('status', __('Report dismissed.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Video $video): array
    {
        return [
            'video' => $video,
            'subjects' => Subject::orderBy('name')->get(),
            'grades' => Grade::orderBy('sequence')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Video $video = null): array
    {
        $schoolId = fn () => app(CurrentSchool::class)->id();

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'video_provider' => ['required', Rule::enum(VideoProvider::class)],
            'youtube_url' => ['nullable', 'required_if:video_provider,youtube', 'string', 'max:255'],
            'file' => [
                Rule::requiredIf(fn () => $request->input('video_provider') === VideoProvider::Upload->value && $video?->storage_key === null),
                'nullable', 'file', 'mimes:'.implode(',', SaveVideo::EXTENSIONS), 'max:'.SaveVideo::MAX_KILOBYTES,
            ],
            'language_code' => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/'],
            'visibility' => ['required', Rule::enum(VideoVisibility::class)],
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId())],
            'grade_id' => ['nullable', 'integer', Rule::exists('grades', 'id')->where('school_id', $schoolId())],
            'topic' => ['nullable', 'string', 'max:255'],
            'curriculum_reference' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
