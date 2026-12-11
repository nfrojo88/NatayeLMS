<?php

namespace App\Domains\Learning\Models;

use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Subject;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Learning\Enums\CourseStatus;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Learning content for a subject and grade. One course can be taught to
 * several sections (class offerings) through course sections.
 */
class Course extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'title', 'description', 'subject_id', 'grade_id',
        'created_by_membership_id', 'visibility', 'status',
    ];

    protected $attributes = ['status' => 'draft', 'visibility' => 'enrolled'];

    protected function casts(): array
    {
        return ['status' => CourseStatus::class];
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'created_by_membership_id');
    }

    /**
     * @return HasMany<CourseSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    /**
     * @return HasMany<CourseModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sequence')->orderBy('id');
    }

    /**
     * @return HasManyThrough<Lesson, CourseModule, $this>
     */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, CourseModule::class, 'course_id', 'module_id');
    }
}
