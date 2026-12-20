<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Communication\Actions\NotifyStudents;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Grading\Actions\ResultsLock;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Validation\ValidationException;

/**
 * Moves an assessment through draft → scheduled → completed → graded →
 * published. "graded" needs a mark (or absent) for every student in the
 * class; "published" shows the marks to students.
 */
class ChangeAssessmentStatus
{
    public const NEXT = [
        'draft' => ['scheduled'],
        'scheduled' => ['completed', 'draft'],
        'completed' => ['graded', 'scheduled'],
        'graded' => ['published', 'completed'],
        'published' => [],
    ];

    public function __construct(
        private readonly TakeQuiz $quiz,
        private readonly NotifyStudents $notify,
        private readonly AnnounceTest $announce,
    ) {}

    public function handle(Assessment $assessment, AssessmentStatus $target): Assessment
    {
        if (! in_array($target->value, self::NEXT[$assessment->status->value], true)) {
            throw ValidationException::withMessages(['status' => __('An assessment that is :assessment_status cannot become :target.', ['assessment_status' => $assessment->status->label(), 'target' => $target->label()])]);
        }

        if ($assessment->status->isFinal() && ResultsLock::isLocked($assessment->class_offering_id, $assessment->term_id)) {
            throw ValidationException::withMessages(['status' => __('Results for this term are already approved.')]);
        }

        match ($target) {
            AssessmentStatus::Scheduled => $this->checkSchedulable($assessment),
            AssessmentStatus::Draft => $this->checkNoAttempts($assessment),
            AssessmentStatus::Completed => $this->closeAttempts($assessment),
            AssessmentStatus::Graded => $this->checkAllMarked($assessment),
            AssessmentStatus::Published => null,
        };

        $wasScheduled = $assessment->status === AssessmentStatus::Scheduled;
        $assessment->update(['status' => $target, 'published_at' => $target === AssessmentStatus::Published ? now() : null]);

        // Paper tests and exams (Decision #99).
        if ($target === AssessmentStatus::Scheduled && ! $wasScheduled && $assessment->wasChanged('status')) {
            $assessment->forceFill(['reminded_at' => null])->save();
            $this->announce->scheduled($assessment);
        }
        if ($target === AssessmentStatus::Draft && $wasScheduled) {
            $this->announce->withdrawn($assessment);
        }

        if ($target === AssessmentStatus::Scheduled && $assessment->isOnline()) {
            $this->notify->handle(
                RecordAttendance::roster($assessment->offering),
                SchoolNotification::KIND_ASSIGNMENT,
                "Online quiz: {$assessment->title}",
                $assessment->scheduled_at && $assessment->scheduled_at->isFuture()
                    ? 'Opens '.app(CurrentSchool::class)->require()->local($assessment->scheduled_at, 'M j, H:i').'.'
                    : 'The quiz is open now.',
                route('learn.quizzes.show', $assessment),
                includeGuardians: true,
            );
        }

        if ($target === AssessmentStatus::Published) {
            $this->notify->handle(
                $assessment->marks()->pluck('student_id'),
                SchoolNotification::KIND_RESULT,
                "Marks released: {$assessment->title}",
                "Your mark for {$assessment->title} is available.",
                route('learn.results'),
                includeGuardians: true,
                guardianBody: "The mark for {$assessment->title} is available.",
            );
        }

        return $assessment;
    }

    private function checkSchedulable(Assessment $assessment): void
    {
        if ($assessment->isOnline() && ! $assessment->questions()->exists()) {
            throw ValidationException::withMessages(['status' => __('Add at least one question first.')]);
        }
    }

    private function checkNoAttempts(Assessment $assessment): void
    {
        if ($assessment->attempts()->exists()) {
            throw ValidationException::withMessages(['status' => __('Students have already started this quiz.')]);
        }
    }

    private function closeAttempts(Assessment $assessment): void
    {
        $assessment->attempts()->where('status', AttemptStatus::InProgress)->get()
            ->each(fn (AssessmentAttempt $attempt) => $this->quiz->forceSubmit($attempt));
    }

    private function checkAllMarked(Assessment $assessment): void
    {
        $roster = RecordAttendance::roster($assessment->offering);
        $marked = $assessment->marks()
            ->where(fn ($q) => $q->whereNotNull('score')->orWhere('is_absent', true))
            ->pluck('student_id');
        $missing = $roster->diff($marked)->count();

        if ($missing > 0) {
            $waiting = $assessment->isOnline()
                ? ' '.__('Students who did not take the quiz need a mark or "absent", and answers waiting for marking must be marked.')
                : '';

            throw ValidationException::withMessages(['status' => trans_choice(':count student still needs a mark.|:count students still need a mark.', $missing).$waiting]);
        }
    }
}
