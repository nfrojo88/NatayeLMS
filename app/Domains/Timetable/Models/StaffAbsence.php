<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Enums\StaffAbsenceReason;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A teacher away from school for one or more days (Decision #102).
 */
class StaffAbsence extends Model
{
    use Auditable, BelongsToSchool;

    /** The longest absence that can be recorded at once. */
    public const MAX_DAYS = 30;

    protected $fillable = ['school_id', 'membership_id', 'starts_on', 'ends_on', 'reason', 'note', 'recorded_by_membership_id'];

    protected $attributes = ['note' => null];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'reason' => StaffAbsenceReason::class,
        ];
    }

    /**
     * @param  Builder<StaffAbsence>  $query
     */
    public function scopeCovering(Builder $query, CarbonInterface $day): void
    {
        $query->whereDate('starts_on', '<=', $day->toDateString())->whereDate('ends_on', '>=', $day->toDateString());
    }

    /** Whether the absence includes this calendar day (compared as dates, whatever the time zone). */
    public function includes(CarbonInterface $day): bool
    {
        $date = $day->toDateString();

        return $this->starts_on->toDateString() <= $date && $this->ends_on->toDateString() >= $date;
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'recorded_by_membership_id');
    }

    /** @return HasMany<CoverAssignment, $this> */
    public function covers(): HasMany
    {
        return $this->hasMany(CoverAssignment::class);
    }
}
