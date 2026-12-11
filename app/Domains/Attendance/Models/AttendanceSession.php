<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Attendance for one class offering on one date.
 */
class AttendanceSession extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = [
        'school_id', 'academic_year_id', 'class_offering_id', 'attendance_date', 'session_label',
        'status', 'recorded_by_membership_id', 'submitted_at', 'approved_by_membership_id', 'approved_at',
    ];

    protected $attributes = ['status' => 'draft', 'session_label' => ''];

    protected function casts(): array
    {
        return [
            'status' => AttendanceSessionStatus::class,
            'attendance_date' => 'date',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === AttendanceSessionStatus::Draft;
    }

    /**
     * @return BelongsTo<ClassOffering, $this>
     */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(ClassOffering::class, 'class_offering_id');
    }

    /**
     * @return HasMany<AttendanceRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'recorded_by_membership_id');
    }

    /**
     * @return BelongsTo<SchoolMembership, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'approved_by_membership_id');
    }
}
