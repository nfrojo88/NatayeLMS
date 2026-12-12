<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\ValidationException;

class ApproveAttendanceSession
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(AttendanceSession $session): AttendanceSession
    {
        if ($session->status !== AttendanceSessionStatus::Submitted) {
            throw ValidationException::withMessages(['status' => __('Only submitted attendance can be approved.')]);
        }

        $session->update([
            'status' => AttendanceSessionStatus::Approved,
            'approved_by_membership_id' => $this->currentSchool->membership()?->id,
            'approved_at' => now(),
        ]);

        return $session;
    }
}
