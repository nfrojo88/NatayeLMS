<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\ExamLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Nataye Academy course, published by Nataye for every school.
 */
class AcademyCourse extends Model
{
    protected $fillable = ['title', 'description', 'exam_level', 'subject', 'language_code', 'is_free', 'is_published', 'created_by_user_id'];

    protected $attributes = ['description' => null, 'language_code' => 'en', 'is_free' => false, 'is_published' => false];

    protected function casts(): array
    {
        return ['exam_level' => ExamLevel::class, 'is_free' => 'boolean', 'is_published' => 'boolean'];
    }

    /** @param Builder<AcademyCourse> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return HasMany<AcademyLesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(AcademyLesson::class)->orderBy('sequence')->orderBy('id');
    }
}
