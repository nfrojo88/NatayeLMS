<?php

namespace App\Domains\Grading\Models;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Grading\Enums\YearEndOutcome;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Whether a student is promoted or repeats the grade at the end of an
 * academic year, with the yearly average it was decided on (Decision #96).
 */
class YearEndDecision extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'section_id', 'outcome', 'average', 'note', 'decided_by_membership_id',
    ];

    protected $attributes = ['note' => null, 'average' => null];

    protected function casts(): array
    {
        return ['outcome' => YearEndOutcome::class, 'average' => 'decimal:2'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'decided_by_membership_id');
    }
}
