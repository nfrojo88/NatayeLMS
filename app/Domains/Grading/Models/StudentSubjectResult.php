<?php

namespace App\Domains\Grading\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Term;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Grading\Enums\ResultStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's weighted term result in one class (subject).
 * raw_score / maximum_score are weight points; percentage = raw / max × 100.
 */
class StudentSubjectResult extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'class_offering_id', 'term_id', 'raw_score', 'maximum_score', 'percentage',
        'grade_label', 'teacher_remark', 'status', 'calculated_at', 'approved_by_membership_id', 'approved_at', 'published_at',
    ];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'status' => ResultStatus::class,
            'raw_score' => 'decimal:2',
            'maximum_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'calculated_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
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
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
