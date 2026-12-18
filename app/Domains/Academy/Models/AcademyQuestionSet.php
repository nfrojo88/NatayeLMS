<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Practice questions: a topic set, a timed mock exam or a past national exam paper.
 */
class AcademyQuestionSet extends Model
{
    protected $fillable = [
        'kind', 'exam_level', 'subject', 'title', 'unit', 'year', 'duration_minutes', 'instructions',
        'is_free', 'is_published', 'created_by_user_id',
    ];

    protected $attributes = ['unit' => null, 'year' => null, 'duration_minutes' => null, 'instructions' => null, 'is_free' => false, 'is_published' => false];

    protected function casts(): array
    {
        return [
            'kind' => SetKind::class, 'exam_level' => ExamLevel::class, 'duration_minutes' => 'integer',
            'is_free' => 'boolean', 'is_published' => 'boolean',
        ];
    }

    /** @param Builder<AcademyQuestionSet> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return HasMany<AcademyQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(AcademyQuestion::class)->orderBy('sequence')->orderBy('id');
    }

    /** @return HasMany<AcademyAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(AcademyAttempt::class);
    }
}
