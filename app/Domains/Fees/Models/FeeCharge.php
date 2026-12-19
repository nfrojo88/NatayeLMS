<?php

namespace App\Domains\Fees\Models;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A fee the school charges, such as "Tuition · Term 1", for one grade or
 * every grade of a year (Decision #118).
 */
class FeeCharge extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'grade_id', 'name', 'amount_birr', 'due_on', 'created_by_membership_id'];

    protected $attributes = ['grade_id' => null];

    protected function casts(): array
    {
        return ['amount_birr' => 'integer', 'due_on' => 'date'];
    }

    /** @return BelongsTo<AcademicYear, $this> */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** @return BelongsTo<Grade, $this> */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /** @return HasMany<FeeBill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(FeeBill::class);
    }

    /** Needs grade loaded. */
    public function audience(): string
    {
        return $this->grade?->name ?? __('All grades');
    }
}
