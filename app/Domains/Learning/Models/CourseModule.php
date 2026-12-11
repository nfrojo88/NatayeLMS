<?php

namespace App\Domains\Learning\Models;

use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A unit of a course. Stored in the "modules" table (Blueprint §6.6).
 */
class CourseModule extends Model
{
    use BelongsToSchool;

    protected $table = 'modules';

    protected $fillable = ['school_id', 'course_id', 'title', 'description', 'sequence', 'is_published'];

    protected $attributes = ['is_published' => false];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sequence' => 'integer'];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'module_id')->orderBy('sequence')->orderBy('id');
    }
}
