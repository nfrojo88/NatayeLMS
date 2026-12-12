<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Academics\Models\Term;
use App\Domains\Access\SystemRoles;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use Illuminate\Validation\ValidationException;

/**
 * Creates a subject offering for a section and assigns (or changes) its teacher.
 */
class SaveClassOffering
{
    public function create(Section $section, Subject $subject, ?Term $term, ?SchoolMembership $teacher): ClassOffering
    {
        if ($term !== null && $term->academic_year_id !== $section->academic_year_id) {
            throw ValidationException::withMessages(['term_id' => __('The term must belong to the section\'s academic year.')]);
        }

        $this->assertTeacher($teacher);

        $exists = ClassOffering::where('section_id', $section->id)
            ->where('subject_id', $subject->id)
            ->where('term_id', $term?->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['subject_id' => __(':subject is already offered to this section.', ['subject' => $subject->name])]);
        }

        return ClassOffering::create([
            'academic_year_id' => $section->academic_year_id,
            'term_id' => $term?->id,
            'grade_id' => $section->grade_id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_membership_id' => $teacher?->id,
        ]);
    }

    public function assignTeacher(ClassOffering $offering, ?SchoolMembership $teacher): void
    {
        $this->assertTeacher($teacher);

        $offering->update(['teacher_membership_id' => $teacher?->id]);
    }

    private function assertTeacher(?SchoolMembership $teacher): void
    {
        if ($teacher === null) {
            return;
        }

        if ($teacher->membership_status === MembershipStatus::Suspended || ! $teacher->hasRole(SystemRoles::TEACHER)) {
            throw ValidationException::withMessages(['teacher_membership_id' => __('Choose a staff member with the Teacher role.')]);
        }
    }
}
