<?php

namespace App\Domains\Academics\Models;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'grade_id', 'section_id',
        'enrollment_date', 'status', 'exit_date',
    ];

    protected array $auditExclude = ['active_key'];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'enrollment_date' => 'date',
            'exit_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
