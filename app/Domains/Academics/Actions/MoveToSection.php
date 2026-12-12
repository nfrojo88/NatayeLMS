<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Section;
use App\Domains\Audit\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * Moves an active enrollment to another section of the same grade and year.
 */
class MoveToSection
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Enrollment $enrollment, Section $target): void
    {
        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw ValidationException::withMessages(['section_id' => __('Only an active enrollment can be moved.')]);
        }

        if ($target->academic_year_id !== $enrollment->academic_year_id || $target->grade_id !== $enrollment->grade_id) {
            throw ValidationException::withMessages(['section_id' => __('Choose a section of the same grade and year. Use promotion to change grade.')]);
        }

        if ($target->id === $enrollment->section_id) {
            return;
        }

        if ($target->capacity !== null && $target->activeEnrollments()->count() >= $target->capacity) {
            throw ValidationException::withMessages(['section_id' => __(':target is full.', ['target' => $target->label()])]);
        }

        $from = $enrollment->section_id;
        $enrollment->update(['section_id' => $target->id]);
        $this->audit->record('enrollments.moved', $enrollment, ['section_id' => $from], ['section_id' => $target->id]);
    }
}
