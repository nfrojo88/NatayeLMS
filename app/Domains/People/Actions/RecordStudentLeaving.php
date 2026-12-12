<?php

namespace App\Domains\People\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transfer out, withdrawal or graduation: closes the active enrollment and
 * records the new status. Records are kept, never deleted (Blueprint §5.5).
 */
class RecordStudentLeaving
{
    public function __construct(private readonly ChangeStudentStatus $changeStatus) {}

    public function handle(Student $student, StudentStatus $status, string $reason, ?Carbon $date = null): void
    {
        if (! $status->hasLeft()) {
            throw ValidationException::withMessages(['status' => __('Choose transferred, withdrawn or graduated.')]);
        }

        if ($student->status->hasLeft()) {
            throw ValidationException::withMessages(['status' => __('This student is already :student_status.', ['student_status' => $student->status->label()])]);
        }

        DB::transaction(function () use ($student, $status, $reason, $date) {
            $enrollmentStatus = match ($status) {
                StudentStatus::Transferred => EnrollmentStatus::Transferred,
                StudentStatus::Graduated => EnrollmentStatus::Completed,
                default => EnrollmentStatus::Withdrawn,
            };

            $student->enrollments()->where('status', EnrollmentStatus::Active)->get()
                ->each(fn ($enrollment) => $enrollment->update([
                    'status' => $enrollmentStatus,
                    'exit_date' => $date ?? now(),
                ]));

            $this->changeStatus->handle($student, $status, $reason);
        });
    }
}
