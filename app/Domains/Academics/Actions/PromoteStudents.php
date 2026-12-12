<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\People\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manual promotion (Build Plan §4): completes each chosen student's enrollment
 * in the source section and enrolls them in the target section of a later year.
 */
class PromoteStudents
{
    public function __construct(private readonly EnrollStudent $enrollStudent) {}

    /**
     * @param  list<int>  $studentIds
     * @return int number of students promoted
     */
    public function handle(Section $from, Section $to, array $studentIds): int
    {
        $from->loadMissing('academicYear');
        $to->loadMissing('academicYear');

        if ($to->academicYear->start_date->lte($from->academicYear->start_date)) {
            throw ValidationException::withMessages(['to_section_id' => __('Promote into a section of a later academic year.')]);
        }

        return DB::transaction(function () use ($from, $to, $studentIds) {
            $enrollments = Enrollment::where('section_id', $from->id)
                ->where('status', EnrollmentStatus::Active)
                ->whereIn('student_id', $studentIds)
                ->with('student')
                ->get();

            if ($enrollments->count() !== count(array_unique($studentIds))) {
                throw ValidationException::withMessages(['students' => __('Some selected students are not actively enrolled in the source section.')]);
            }

            foreach ($enrollments as $enrollment) {
                $enrollment->update(['status' => EnrollmentStatus::Completed, 'exit_date' => now()]);
                $this->enrollStudent->handle($enrollment->student, $to);
            }

            return $enrollments->count();
        });
    }
}
