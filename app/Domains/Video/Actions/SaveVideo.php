<?php

namespace App\Domains\Video\Actions;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Models\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Add or change a library video: an uploaded file on the private disk or a
 * YouTube video, with its subject, grade and topic.
 */
class SaveVideo
{
    public const EXTENSIONS = ['mp4', 'webm'];

    public const MAX_KILOBYTES = 500 * 1024;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array{title: string, description?: string|null, video_provider: string, youtube_url?: string|null, language_code?: string|null, visibility: string, subject_id?: int|null, grade_id?: int|null, topic?: string|null, curriculum_reference?: string|null}  $data
     */
    public function handle(array $data, ?UploadedFile $file = null, ?Video $video = null): Video
    {
        $provider = VideoProvider::from($data['video_provider']);
        $source = $this->source($provider, $data, $file, $video);
        $old = $video?->storage_key;

        try {
            $video = DB::transaction(function () use ($data, $provider, $source, $video) {
                $video ??= new Video(['created_by_user_id' => auth()->id()]);
                $video->fill([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'video_provider' => $provider,
                    'language_code' => $data['language_code'] ?? null,
                    'visibility' => $data['visibility'],
                ] + $source)->save();

                $video->metadata()->updateOrCreate([], [
                    'subject_id' => $data['subject_id'] ?? null,
                    'grade_id' => $data['grade_id'] ?? null,
                    'topic' => $data['topic'] ?? null,
                    'curriculum_reference' => $data['curriculum_reference'] ?? null,
                ]);

                return $video;
            });
        } catch (Throwable $e) {
            if (isset($source['storage_key']) && $source['storage_key'] !== $old) {
                Storage::disk(Video::DISK)->delete($source['storage_key']);
            }
            throw $e;
        }

        if ($old !== null && $old !== $video->storage_key) {
            Storage::disk(Video::DISK)->delete($old);
        }

        return $video;
    }

    public function delete(Video $video): void
    {
        if ($video->lessons()->exists()) {
            throw ValidationException::withMessages(['video' => __('This video is used in lessons. Remove it from those lessons first.')]);
        }

        $key = $video->storage_key;
        $video->delete();

        if ($key !== null) {
            Storage::disk(Video::DISK)->delete($key);
        }
    }

    /**
     * Pull the 11-character video id out of a YouTube address.
     */
    public static function youtubeId(?string $url): ?string
    {
        $url = trim((string) $url);

        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
            return $url;
        }

        $pattern = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/|youtube-nocookie\.com/embed/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, $url, $m) ? $m[1] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function source(VideoProvider $provider, array $data, ?UploadedFile $file, ?Video $video): array
    {
        if ($provider === VideoProvider::YouTube) {
            $id = self::youtubeId($data['youtube_url'] ?? null)
                ?? throw ValidationException::withMessages(['youtube_url' => __('Enter a YouTube video address, for example https://www.youtube.com/watch?v=…')]);

            return ['provider_video_id' => $id, 'storage_key' => null, 'original_filename' => null, 'mime_type' => null, 'file_size' => null,
                'duration_seconds' => $video?->provider_video_id === $id ? $video->duration_seconds : null];
        }

        if ($file === null) {
            if ($video?->storage_key !== null) {
                return ['provider_video_id' => null];
            }

            throw ValidationException::withMessages(['file' => __('Choose a video file to upload.')]);
        }

        $extension = strtolower($file->getClientOriginalExtension());

        $mime = (string) $file->getMimeType();

        if (! in_array($extension, self::EXTENSIONS, true) || ! (str_starts_with($mime, 'video/') || $mime === 'application/mp4')) {
            throw ValidationException::withMessages(['file' => __('Upload an MP4 or WebM video.')]);
        }

        $school = $this->currentSchool->require();
        $path = $file->storeAs("schools/{$school->id}/videos", Str::uuid().'.'.$extension, Video::DISK);

        return [
            'provider_video_id' => null,
            'storage_key' => $path,
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $extension === 'webm' ? 'video/webm' : 'video/mp4',
            'file_size' => $file->getSize(),
            'duration_seconds' => null,
        ];
    }
}
