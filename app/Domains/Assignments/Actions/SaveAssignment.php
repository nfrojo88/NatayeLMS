<?php

namespace App\Domains\Assignments\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Create or update an assignment for a class. With selected students it is
 * set only for them; without, for the whole class.
 */
class SaveAssignment
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array<string, mixed>  $data  validated fields
     * @param  list<int>  $studentIds
     */
    public function handle(ClassOffering $offering, array $data, array $studentIds = [], ?Assignment $assignment = null): Assignment
    {
        if ($assignment !== null && $assignment->status === AssignmentStatus::Closed) {
            throw ValidationException::withMessages(['title' => __('A closed assignment cannot be changed.')]);
        }

        if (isset($data['available_at'], $data['due_at']) && $data['due_at'] <= $data['available_at']) {
            throw ValidationException::withMessages(['due_at' => __('The due date must be after the date it becomes available.')]);
        }

        $roster = RecordAttendance::roster($offering);
        $outside = collect($studentIds)->diff($roster);

        if ($outside->isNotEmpty()) {
            throw ValidationException::withMessages(['student_ids' => __('Selected students must be enrolled in this class.')]);
        }

        return DB::transaction(function () use ($offering, $data, $studentIds, $assignment) {
            $assignment ??= new Assignment([
                'class_offering_id' => $offering->id,
                'course_section_id' => $offering->courseSection?->id,
                'created_by_membership_id' => $this->currentSchool->membership()?->id,
            ]);

            $assignment->fill($data)->save();

            $assignment->targets()->delete();
            foreach (array_unique($studentIds) as $studentId) {
                $assignment->targets()->create(['student_id' => $studentId]);
            }

            return $assignment;
        });
    }
}
