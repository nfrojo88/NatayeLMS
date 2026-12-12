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
                throw ValidationException::withMessages(['section_id' => __('A :student_status student cannot be enrolled.', ['student_status' => $student->status->label()])]);
            }

            if (! $year->status->acceptsEnrollment()) {
                throw ValidationException::withMessages(['section_id' => __(':year is :year_status and no longer accepts enrollments.', ['year' => $year->name, 'year_status' => $year->status->label()])]);
            }

            $alreadyEnrolled = Enrollment::where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active)
                ->lockForUpdate()
                ->exists();

            if ($alreadyEnrolled) {
                throw ValidationException::withMessages(['section_id' => __(':student already has an active enrollment in :year.', ['student' => $student->fullName(), 'year' => $year->name])]);
            }

            if ($section->capacity !== null && $section->activeEnrollments()->count() >= $section->capacity) {
                throw ValidationException::withMessages(['section_id' => __(':section is full (:capacity students).', ['section' => $section->label(), 'capacity' => $section->capacity])]);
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
