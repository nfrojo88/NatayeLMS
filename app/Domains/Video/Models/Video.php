<?php

namespace App\Domains\Video\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Enums\VideoVisibility;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Video extends Model
{
    use Auditable, BelongsToSchool;

    public const DISK = 'local';

    protected $fillable = [
        'school_id', 'title', 'description', 'video_provider', 'provider_video_id', 'storage_key', 'original_filename',
        'mime_type', 'file_size', 'duration_seconds', 'language_code', 'visibility', 'status', 'blocked_reason',
        'created_by_user_id', 'published_at',
    ];

    protected $attributes = ['status' => 'draft', 'visibility' => 'school'];

    protected function casts(): array
    {
        return [
            'video_provider' => VideoProvider::class,
            'visibility' => VideoVisibility::class,
            'status' => VideoStatus::class,
            'published_at' => 'datetime',
            'file_size' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === VideoStatus::Published;
    }

    /**
     * Privacy-enhanced YouTube embed address (no cookies until play).
     */
    public function embedUrl(): ?string
    {
        return $this->video_provider === VideoProvider::YouTube
            ? 'https://www.youtube-nocookie.com/embed/'.$this->provider_video_id.'?rel=0'
            : null;
    }

    public function durationLabel(): ?string
    {
        if (! $this->duration_seconds) {
            return null;
        }

        return sprintf('%d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60);
    }

    /**
     * @return HasOne<VideoLearningMetadata, $this>
     */
    public function metadata(): HasOne
    {
        return $this->hasOne(VideoLearningMetadata::class);
    }

    /**
     * @return HasMany<VideoReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(VideoReport::class);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
