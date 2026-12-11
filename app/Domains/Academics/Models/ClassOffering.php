<?php

namespace App\Domains\Academics\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Learning\Models\CourseSection;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A subject taught to one section in an academic year (optionally one term).
 */
class ClassOffering extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'academic_year_id', 'term_id', 'grade_id', 'section_id',
        'subject_id', 'teacher_membership_id', 'status',
    ];

    protected $attributes = ['status' => 'active'];

    protected array $auditExclude = ['term_key'];

    /**
     * "Mathematics · Grade 1 A" (needs section.grade and subject loaded).
     */
    public function label(): string
    {
        return $this->subject->name.' · '.$this->section->label();
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return HasOne<CourseSection, $this>
     */
    public function courseSection(): HasOne
    {
        return $this->hasOne(CourseSection::class);
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }
}
