<?php

namespace App\Domains\Assignments\Actions;

use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use Illuminate\Validation\ValidationException;

class PublishAssignment
{
    public function __construct(private readonly NotifyStudents $notify) {}

    public function handle(Assignment $assignment): Assignment
    {
        if ($assignment->status !== AssignmentStatus::Draft) {
            throw ValidationException::withMessages(['status' => __('Only drafts can be published.')]);
        }

        $assignment->update(['status' => AssignmentStatus::Published, 'published_at' => now()]);

        $due = $assignment->due_at ? ' Due '.$assignment->due_at->format('M j, H:i').'.' : '';
        $this->notify->handle(
            $assignment->studentIds(),
            SchoolNotification::KIND_ASSIGNMENT,
            "New assignment: {$assignment->title}",
            "A new assignment was set in {$assignment->offering->subject->name}.{$due}",
            route('learn.assignments.show', $assignment),
            includeGuardians: true,
        );

        return $assignment;
    }

    public function close(Assignment $assignment): Assignment
    {
        if ($assignment->status !== AssignmentStatus::Published) {
            throw ValidationException::withMessages(['status' => __('Only published assignments can be closed.')]);
        }

        $assignment->update(['status' => AssignmentStatus::Closed]);

        return $assignment;
    }
}
