<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAnswer;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\People\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Online quiz attempts: one per student. Multiple choice and true/false are
 * marked automatically; short answers matching an accepted answer too, the
 * rest wait for the teacher. When every answer has a score, the total
 * becomes the student's mark.
 */
class TakeQuiz
{
    public function start(Assessment $assessment, Student $student): AssessmentAttempt
    {
        $attempt = AssessmentAttempt::firstOrNew(['assessment_id' => $assessment->id, 'student_id' => $student->id]);

        if (! $attempt->exists) {
            if (! $assessment->isOpen()) {
                throw ValidationException::withMessages(['answers' => __('This quiz is not open.')]);
            }

            $attempt->fill(['started_at' => now(), 'status' => AttemptStatus::InProgress])->save();
        }

        return $attempt;
    }

    /**
     * @param  array<int|string, mixed>  $answers  keyed by question id
     */
    public function submit(AssessmentAttempt $attempt, array $answers): AssessmentAttempt
    {
        $assessment = $attempt->assessment;

        if ($attempt->status !== AttemptStatus::InProgress) {
            throw ValidationException::withMessages(['answers' => __('You have already submitted this quiz.')]);
        }

        if (! $assessment->isOpen()) {
            throw ValidationException::withMessages(['answers' => __('This quiz has closed.')]);
        }

        return DB::transaction(function () use ($attempt, $assessment, $answers) {
            foreach ($assessment->questions as $question) {
                $value = $this->normalise($question, $answers[$question->id] ?? null);

                AssessmentAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    ['answer_json' => ['value' => $value], 'score_awarded' => $this->autoScore($question, $value)],
                );
            }

            $attempt->update(['status' => AttemptStatus::Submitted, 'submitted_at' => now()]);

            return $this->finishIfMarked($attempt);
        });
    }

    /**
     * Close an attempt that was started but not submitted (quiz closed):
     * unanswered questions score 0.
     */
    public function forceSubmit(AssessmentAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            foreach ($attempt->assessment->questions as $question) {
                AssessmentAnswer::firstOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    ['answer_json' => ['value' => null], 'score_awarded' => 0],
                );
            }

            $attempt->update(['status' => AttemptStatus::Submitted, 'submitted_at' => now()]);
            $this->finishIfMarked($attempt);
        });
    }

    /**
     * The teacher marks one answer by hand.
     */
    public function mark(AssessmentAnswer $answer, float $score, ?string $feedback): AssessmentAnswer
    {
        $points = (float) $answer->question->points;

        if ($score < 0 || $score > $points) {
            throw ValidationException::withMessages(['score' => __('The score must be between 0 and :points.', ['points' => $points])]);
        }

        if ($answer->attempt->assessment->status->isFinal()) {
            throw ValidationException::withMessages(['score' => __('Marks are final; reopen the assessment to change them.')]);
        }

        return DB::transaction(function () use ($answer, $score, $feedback) {
            $answer->update(['score_awarded' => $score, 'feedback' => $feedback]);
            $this->finishIfMarked($answer->attempt);

            return $answer;
        });
    }

    private function finishIfMarked(AssessmentAttempt $attempt): AssessmentAttempt
    {
        $answers = $attempt->answers()->get();

        if ($answers->contains(fn (AssessmentAnswer $a) => $a->score_awarded === null)) {
            return $attempt;
        }

        $total = (float) $answers->sum(fn (AssessmentAnswer $a) => (float) $a->score_awarded);
        $attempt->update(['status' => AttemptStatus::Marked, 'total_score' => $total]);

        AssessmentMark::updateOrCreate(
            ['assessment_id' => $attempt->assessment_id, 'student_id' => $attempt->student_id],
            ['score' => $total, 'is_absent' => false],
        );

        return $attempt;
    }

    private function normalise(AssessmentQuestion $question, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($question->question_type) {
            QuestionType::MultipleChoice => is_numeric($value) && isset($question->options()[(int) $value]) ? (int) $value : null,
            QuestionType::TrueFalse => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            QuestionType::ShortAnswer => mb_substr(trim((string) $value), 0, 2000),
        };
    }

    /**
     * Points for an answer, or null when a teacher must decide.
     */
    private function autoScore(AssessmentQuestion $question, mixed $value): ?float
    {
        $points = (float) $question->points;
        $key = $question->answer_key_json ?? [];

        if ($value === null) {
            return 0.0;
        }

        return match ($question->question_type) {
            QuestionType::MultipleChoice, QuestionType::TrueFalse => $value === ($key['correct'] ?? null) ? $points : 0.0,
            QuestionType::ShortAnswer => collect($key['accepted'] ?? [])
                ->contains(fn ($accepted) => mb_strtolower(trim((string) $accepted)) === mb_strtolower((string) $value))
                ? $points
                : null,
        };
    }
}
