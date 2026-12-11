<?php

namespace App\Domains\Learning\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A course taught to one class (class offering). Its students come from the
 * section's active enrollments (see SyncCourseEnrollments).
 */
class CourseSection extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'course_id', 'class_offering_id', 'name', 'start_date', 'end_date', 'status'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return HasMany<CourseEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }
}
