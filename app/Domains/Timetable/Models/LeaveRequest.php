<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Enums\LeaveStatus;
use App\Domains\Timetable\Enums\StaffAbsenceReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member of staff asking for leave (Decision #109). When a teacher's
 * request is approved it becomes a staff absence for cover (#102).
 */
class LeaveRequest extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'membership_id', 'starts_on', 'ends_on', 'reason', 'note', 'status',
        'decided_by_membership_id', 'decided_at', 'decision_note', 'staff_absence_id',
    ];

    protected $attributes = ['note' => null, 'status' => 'pending', 'decision_note' => null];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'reason' => StaffAbsenceReason::class,
            'status' => LeaveStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function days(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on) + 1;
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'decided_by_membership_id');
    }

    /** @return BelongsTo<StaffAbsence, $this> */
    public function absence(): BelongsTo
    {
        return $this->belongsTo(StaffAbsence::class, 'staff_absence_id');
    }
}
