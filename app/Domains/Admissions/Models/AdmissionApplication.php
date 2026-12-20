<?php

namespace App\Domains\Admissions\Models;

use App\Domains\Academics\Models\Grade;
use App\Domains\Admissions\ApplicationStatus;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A family's online application for a place (Decision #119).
 */
class AdmissionApplication extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'reference', 'grade_id', 'child_first_name', 'child_middle_name', 'child_last_name', 'date_of_birth', 'gender',
        'previous_school', 'guardian_name', 'relationship', 'phone', 'email', 'notes', 'status', 'interview_at', 'interview_note',
        'decision_note', 'staff_note', 'decided_at', 'decided_by_membership_id', 'student_id',
    ];

    protected $attributes = ['status' => 'submitted'];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'date_of_birth' => 'date',
            'interview_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Grade, $this> */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'decided_by_membership_id');
    }

    public function childName(): string
    {
        return trim(implode(' ', array_filter([$this->child_first_name, $this->child_middle_name, $this->child_last_name])));
    }
}
