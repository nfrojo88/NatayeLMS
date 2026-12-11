<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\People\Actions\ChangeStudentStatus;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Places a student in a section for an academic year (Blueprint §5.4).
 */
class EnrollStudent
{
    public function __construct(private readonly ChangeStudentStatus $changeStatus) {}

    public function handle(Student $student, Section $section, ?Carbon $date = null): Enrollment
    {
        return DB::transaction(function () use ($student, $section, $date) {
            $section->loadMissing(['academicYear', 'grade']);
            $year = $section->academicYear;

            if (! $student->status->canEnroll()) {
                throw ValidationException::withMessages(['section_id' => "A {$student->status->value} student cannot be enrolled."]);
            }

            if (! $year->status->acceptsEnrollment()) {
                throw ValidationException::withMessages(['section_id' => "{$year->name} is {$year->status->value} and no longer accepts enrollments."]);
            }

            $alreadyEnrolled = Enrollment::where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active)
                ->lockForUpdate()
                ->exists();

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages(['section_id' => "{$student->fullName()} already has an active enrollment in {$year->name}."]);
            }

            if ($section->capacity !== null && $section->activeEnrollments()->count() >= $section->capacity) {
                throw ValidationException::withMessages(['section_id' => "{$section->label()} is full ({$section->capacity} students)."]);
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'grade_id' => $section->grade_id,
                'section_id' => $section->id,
                'enrollment_date' => $date ?? now(),
                'status' => EnrollmentStatus::Active,
            ]);

            if ($student->status === StudentStatus::Applicant) {
                $this->changeStatus->handle($student, StudentStatus::Active, "Enrolled in {$section->label()}, {$year->name}");
            }

            return $enrollment;
        });
    }
}
