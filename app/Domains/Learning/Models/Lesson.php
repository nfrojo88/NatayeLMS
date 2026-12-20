<?php

namespace App\Domains\Learning\Models;

use App\Domains\Learning\Enums\LessonContentType;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Video\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Lesson extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'module_id', 'title', 'content_type', 'content_body', 'external_url',
        'video_id', 'sequence', 'estimated_minutes', 'is_published', 'published_at',
    ];

    protected $attributes = ['is_published' => false, 'content_type' => 'text'];

    protected function casts(): array
    {
        return [
            'content_type' => LessonContentType::class,
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sequence' => 'integer',
            'estimated_minutes' => 'integer',
        ];
    }

    /**
     * Lessons students can see: published lesson, module and course.
     *
     * @param  Builder<Lesson>  $query
     */
    public function scopeVisibleToStudents(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereHas('module', fn (Builder $m) => $m->where('is_published', true)
                ->whereHas('course', fn (Builder $c) => $c->where('status', 'published')));
    }

    /**
     * The lesson text as safe HTML. Raw HTML in the text is removed.
     */
    public function bodyHtml(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->content_body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }

    /**
     * @return BelongsTo<CourseModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'module_id');
    }

    /**
     * @return BelongsToMany<LearningResource, $this>
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(LearningResource::class, 'lesson_resources', 'lesson_id', 'resource_id');
    }

    /**
     * The check-your-understanding questions at the end of the lesson.
     *
     * @return HasMany<LessonQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(LessonQuestion::class)->orderBy('sequence')->orderBy('id');
    }

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
