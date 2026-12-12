<?php

namespace App\Domains\Learning\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\CourseSection;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Give a class its course: either a new course for the subject and grade,
 * or an existing one (so sections of a grade can share content).
 */
class CreateCourseForOffering
{
    public function __construct(
        private readonly SyncCourseEnrollments $sync,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function handle(ClassOffering $offering, ?Course $course = null, ?string $title = null): CourseSection
    {
        if ($offering->courseSection()->exists()) {
            throw ValidationException::withMessages(['course_id' => __('This class already has a course.')]);
        }

        if ($course !== null && ($course->subject_id !== $offering->subject_id || $course->grade_id !== $offering->grade_id)) {
            throw ValidationException::withMessages(['course_id' => __('Choose a course for the same subject and grade.')]);
        }

        $offering->loadMissing(['subject', 'section.grade', 'academicYear']);

        return DB::transaction(function () use ($offering, $course, $title) {
            $course ??= Course::create([
                'title' => filled($title) ? $title : "{$offering->subject->name} · {$offering->section->grade->name}",
                'subject_id' => $offering->subject_id,
                'grade_id' => $offering->grade_id,
                'created_by_membership_id' => $this->currentSchool->membership()?->id,
            ]);

            $courseSection = CourseSection::create([
                'course_id' => $course->id,
                'class_offering_id' => $offering->id,
                'name' => $offering->section->label().' · '.$offering->academicYear->name,
                'start_date' => $offering->academicYear->start_date,
                'end_date' => $offering->academicYear->end_date,
            ]);

            $this->sync->forCourseSection($courseSection->setRelation('offering', $offering));

            return $courseSection;
        });
    }
}
