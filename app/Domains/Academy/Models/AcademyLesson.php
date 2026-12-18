<?php

namespace App\Domains\Academy\Models;

use App\Domains\Video\Enums\VideoProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * One lesson of an academy course: a video (uploaded or YouTube) and notes.
 */
class AcademyLesson extends Model
{
    public const DISK = 'local';

    protected $fillable = [
        'academy_course_id', 'title', 'body', 'video_provider', 'provider_video_id', 'storage_key',
        'original_filename', 'mime_type', 'file_size', 'sequence', 'is_free',
    ];

    protected $attributes = ['body' => null, 'video_provider' => null, 'provider_video_id' => null, 'storage_key' => null, 'is_free' => false];

    protected function casts(): array
    {
        return ['video_provider' => VideoProvider::class, 'is_free' => 'boolean', 'sequence' => 'integer', 'file_size' => 'integer'];
    }

    public function hasVideo(): bool
    {
        return $this->provider_video_id !== null || $this->storage_key !== null;
    }

    /** Privacy-enhanced YouTube embed address (no cookies until play). */
    public function embedUrl(): ?string
    {
        return $this->video_provider === VideoProvider::YouTube && $this->provider_video_id
            ? 'https://www.youtube-nocookie.com/embed/'.$this->provider_video_id.'?rel=0'
            : null;
    }

    /** The notes as safe HTML (Markdown, raw HTML stripped). */
    public function bodyHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    /** @return BelongsTo<AcademyCourse, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(AcademyCourse::class, 'academy_course_id');
    }

    /** @return HasMany<AcademyLessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(AcademyLessonProgress::class);
    }
}
