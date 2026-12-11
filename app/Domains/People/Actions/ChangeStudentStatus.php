<?php

namespace App\Domains\People\Actions;

use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentStatusChange;
use Illuminate\Support\Facades\Auth;

/**
 * Every student status change is kept as history (Blueprint §5.3 C).
 */
class ChangeStudentStatus
{
    public function handle(Student $student, StudentStatus $to, ?string $reason = null): void
    {
        $from = $student->exists ? $student->status : null;

        if ($from === $to) {
            return;
        }

        $student->update(['status' => $to]);

        StudentStatusChange::create([
            'student_id' => $student->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by_user_id' => Auth::id(),
            'changed_at' => now(),
        ]);
    }

    public function recordInitial(Student $student, ?string $reason = null): void
    {
        StudentStatusChange::create([
            'student_id' => $student->id,
            'from_status' => null,
            'to_status' => $student->status,
            'reason' => $reason,
            'changed_by_user_id' => Auth::id(),
            'changed_at' => now(),
        ]);
    }
}
