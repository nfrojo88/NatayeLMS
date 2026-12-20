<?php

namespace App\Domains\StaffAttendance\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\StaffAttendance\StaffAttendanceStatus;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Whether a staff member was at school on a day (Decision #120).
 */
class StaffAttendanceRecord extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'membership_id', 'date', 'status', 'arrived_at', 'left_at', 'note', 'self_checked_in', 'recorded_by_membership_id'];

    protected $attributes = ['arrived_at' => null, 'left_at' => null, 'note' => null, 'self_checked_in' => false];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'status' => StaffAttendanceStatus::class, 'self_checked_in' => 'boolean'];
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
}
