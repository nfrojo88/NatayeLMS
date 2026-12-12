<?php

namespace App\Domains\Assignments\Actions;

use App\Domains\Assignments\Enums\SubmissionStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentGrade;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\ValidationException;

/**
 * Score and feedback for a submission. Nothing is visible to the student
 * until the grade is released.
 */
class GradeSubmission
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly NotifyStudents $notify,
    ) {}

    public function handle(AssignmentSubmission $submission, float $score, ?string $feedback, bool $release = false): AssignmentGrade
    {
        $max = (float) $submission->assignment->max_score;

        if ($score < 0 || $score > $max) {
            throw ValidationException::withMessages(['score' => __('The score must be between 0 and :max.', ['max' => $max])]);
        }

        $grade = AssignmentGrade::updateOrCreate(
            ['submission_id' => $submission->id],
            [
                'grader_membership_id' => $this->currentSchool->membership()?->id,
                'score' => $score,
                'feedback' => $feedback,
                'graded_at' => now(),
            ],
        );

        $submission->update(['status' => SubmissionStatus::Graded]);

        if ($release && ! $grade->isReleased()) {
            $grade->update(['released_at' => now()]);
            $this->notifyReleased($submission->assignment, [$submission->student_id]);
        }

        return $grade;
    }

    /**
     * Release every graded, unreleased submission of the assignment.
     */
    public function releaseAll(Assignment $assignment): int
    {
        $grades = AssignmentGrade::whereNull('released_at')
            ->whereHas('submission', fn ($q) => $q->where('assignment_id', $assignment->id))
            ->with('submission')
            ->get();

        foreach ($grades as $grade) {
            $grade->update(['released_at' => now()]);
        }

        $this->notifyReleased($assignment, $grades->pluck('submission.student_id')->all());

        return $grades->count();
    }

    /**
     * @param  list<int>  $studentIds
     */
    private function notifyReleased(Assignment $assignment, array $studentIds): void
    {
        $this->notify->handle(
            $studentIds,
            SchoolNotification::KIND_RESULT,
            "Graded: {$assignment->title}",
            'Your teacher has returned your work with a score and feedback.',
            route('learn.assignments.show', $assignment),
            includeGuardians: true,
            guardianBody: "A grade and feedback for {$assignment->title} are available.",
        );
    }
}
