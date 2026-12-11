<?php

namespace App\Domains\Learning\Models;

use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrollment extends Model
{
    use BelongsToSchool;

    public const ACTIVE = 'active';

    public const DROPPED = 'dropped';

    protected $fillable = ['school_id', 'course_section_id', 'student_id', 'enrolled_at', 'status'];

    protected function casts(): array
    {
        return ['enrolled_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<CourseSection, $this>
     */
    public function courseSection(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
