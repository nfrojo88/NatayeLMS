<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student who left school before the end of the day, and who collected
 * them (Decision #105).
 */
class EarlyDeparture extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'left_at', 'collected_by', 'on_pickup_list', 'reason', 'recorded_by_membership_id'];

    protected function casts(): array
    {
        return ['left_at' => 'datetime', 'on_pickup_list' => 'boolean'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolMembership, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'recorded_by_membership_id');
    }
}
