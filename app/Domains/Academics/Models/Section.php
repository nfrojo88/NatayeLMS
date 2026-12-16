<?php

namespace App\Domains\Academics\Models;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'grade_id', 'name', 'capacity', 'room', 'homeroom_membership_id', 'status'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function label(): string
    {
        return "{$this->grade->name} {$this->name}";
    }

    /**
     * The homeroom (class) teacher in charge of the section (Decision #93).
     *
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'homeroom_membership_id');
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
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', EnrollmentStatus::Active);
    }

    /**
     * @return HasMany<ClassOffering, $this>
     */
    public function offerings(): HasMany
    {
        return $this->hasMany(ClassOffering::class);
    }
}
