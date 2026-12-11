<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Learning\Models\CourseEnrollment;
use App\Domains\Learning\Models\CourseSection;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps course enrollments equal to the section's active enrollments:
 * new students are added, students who left or moved are marked dropped
 * (their progress is kept).
 */
class SyncCourseEnrollments
{
    /**
     * Sync every course taught to the given sections.
     *
     * @param  iterable<int|null>  $sectionIds
     */
    public function forSections(iterable $sectionIds): void
    {
        $ids = collect($sectionIds)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return;
        }

        CourseSection::whereHas('offering', fn (Builder $q) => $q->whereIn('section_id', $ids))
            ->with('offering')
            ->get()
            ->each(fn (CourseSection $courseSection) => $this->forCourseSection($courseSection));
    }

    public function forCourseSection(CourseSection $courseSection): void
    {
        $offering = $courseSection->offering;

        if ($offering === null) {
            return;
        }

        $active = Enrollment::where('section_id', $offering->section_id)
            ->where('status', EnrollmentStatus::Active)
            ->pluck('student_id')
            ->flip();

        $existing = $courseSection->enrollments()->get()->keyBy('student_id');

        foreach ($active->keys() as $studentId) {
            $enrollment = $existing->get($studentId);

            if ($enrollment === null) {
                $courseSection->enrollments()->create([
                    'student_id' => $studentId,
                    'enrolled_at' => now(),
                    'status' => CourseEnrollment::ACTIVE,
                ]);
            } elseif ($enrollment->status !== CourseEnrollment::ACTIVE) {
                $enrollment->update(['status' => CourseEnrollment::ACTIVE]);
            }
        }

        $existing
            ->reject(fn (CourseEnrollment $e) => $active->has($e->student_id))
            ->where('status', CourseEnrollment::ACTIVE)
            ->each(fn (CourseEnrollment $e) => $e->update(['status' => CourseEnrollment::DROPPED]));
    }
}
