<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One student's mark in an attendance session. Changes after submission
 * are kept in attendance_change_logs instead of the audit log.
 */
class AttendanceRecord extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'attendance_session_id', 'student_id', 'status', 'minutes_late', 'remarks', 'marked_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'minutes_late' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AttendanceSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<AttendanceChangeLog, $this>
     */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(AttendanceChangeLog::class)->latest('changed_at')->latest('id');
    }
}
