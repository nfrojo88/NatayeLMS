<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Attendance\Enums\AttendanceStatus;
use App\Domains\Attendance\Models\AttendanceChangeLog;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Change a submitted mark. A status change is never silent: it is written
 * to attendance_change_logs with the reason (Build Plan, Phase 3).
 */
class CorrectAttendanceRecord
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(AttendanceRecord $record, AttendanceStatus $status, string $reason, ?int $minutesLate = null, ?string $remarks = null): AttendanceRecord
    {
        if ($record->session->isDraft()) {
            throw ValidationException::withMessages(['status' => __('This attendance is still a draft; edit it on the class attendance page.')]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => __('Give a reason for the correction.')]);
        }

        return DB::transaction(function () use ($record, $status, $reason, $minutesLate, $remarks) {
            if ($record->status !== $status) {
                AttendanceChangeLog::create([
                    'attendance_record_id' => $record->id,
                    'old_status' => $record->status,
                    'new_status' => $status,
                    'reason' => trim($reason),
                    'changed_by_user_id' => Auth::id(),
                    'changed_at' => now(),
                ]);
            }

            $record->update([
                'status' => $status,
                'minutes_late' => $status === AttendanceStatus::Late ? $minutesLate : null,
                'remarks' => $remarks,
                'marked_by_membership_id' => $this->currentSchool->membership()?->id,
            ]);

            return $record;
        });
    }
}
