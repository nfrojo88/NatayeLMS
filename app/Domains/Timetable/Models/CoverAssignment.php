<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who covers one period of an absent teacher on one day. No cover teacher
 * means the class was told it has no teacher for that period (Decision #102).
 */
class CoverAssignment extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'staff_absence_id', 'class_timetable_id', 'cover_date', 'cover_membership_id', 'assigned_by_membership_id',
    ];

    protected function casts(): array
    {
        return ['cover_date' => 'immutable_date'];
    }

    /** @return BelongsTo<StaffAbsence, $this> */
    public function absence(): BelongsTo
    {
        return $this->belongsTo(StaffAbsence::class, 'staff_absence_id');
    }

    /** @return BelongsTo<TimetableEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'class_timetable_id');
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function coverTeacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'cover_membership_id');
    }
}
