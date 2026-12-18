<?php

namespace App\Domains\Grading\Models;

use App\Domains\Academics\Models\Term;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Grading\Enums\ConductGrade;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The class teacher's conduct grade and comment for a student's term
 * report card (Decision #94).
 */
class ReportCardComment extends Model
{
    use Auditable, BelongsToSchool;

    public const MAX_LENGTH = 500;

    protected $fillable = ['school_id', 'student_id', 'term_id', 'conduct', 'comment', 'written_by_membership_id'];

    protected $attributes = ['conduct' => null, 'comment' => null];

    protected function casts(): array
    {
        return ['conduct' => ConductGrade::class];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Term, $this> */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function writtenBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'written_by_membership_id');
    }
}
