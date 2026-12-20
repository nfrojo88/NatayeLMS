<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AttemptStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentAnswer;
use App\Domains\Assessments\Models\AssessmentAttempt;
use App\Domains\Assessments\Models\AssessmentMark;
use App\Domains\Assessments\Models\AssessmentQuestion;
use App\Domains\People\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Online quiz attempts: one per student. Multiple choice and true/false are
 * marked automatically; short answers matching an accepted answer too, the
 * rest wait for the teacher. When every answer has a score, the total
 * becomes the student's mark.
 *
 * A quiz can have a time limit (Decision #121): each attempt gets a
 * deadline, answers are saved as the student goes, and an attempt past its
 * deadline is submitted with the answers saved so far.
 */
class TakeQuiz
{
    /** Seconds after the deadline in which a submission still counts (slow connections). */
    public const GRACE_SECONDS = 90;

    public function start(Assessment $assessment, Student $student): AssessmentAttempt
    {
        $attempt = AssessmentAttempt::firstOrNew(['assessment_id' => $assessment->id, 'student_id' => $student->id]);

        if (! $attempt->exists) {
            if (! $assessment->isOpen()) {
                throw ValidationException::withMessages(['answers' => __('This quiz is not open.')]);
            }

            $attempt->fill([
                'started_at' => now(),
                'deadline_at' => self::deadlineFor($assessment, now()),
                'status' => AttemptStatus::InProgress,
            ])->save();
        }

        return $attempt;
    }

    /**
     * When an attempt started now must end: the time limit or the closing
     * time, whichever comes first.
     */
    public static function deadlineFor(Assessment $assessment, \DateTimeInterface $start): ?\DateTimeInterface
    {
        $limit = $assessment->time_limit_minutes ? now()->setTimestamp($start->getTimestamp())->addMinutes($assessment->time_limit_minutes) : null;
        $closes = $assessment->closes_at;

        if ($limit === null || $closes === null) {
            return $limit ?? $closes;
        }

        return $limit->lt($closes) ? $limit : $closes;
    }

    /**
     * Whether the attempt is still in progress but past its deadline and
     * the grace period.
     */
    public static function isOverdue(AssessmentAttempt $attempt): bool
    {
        return $attempt->status === AttemptStatus::InProgress
            && $attempt->deadline_at !== null
            && $attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS)->isPast();
    }

    /**
     * Submit an attempt whose time is up, with its saved answers.
     */
    public function expireIfOverdue(AssessmentAttempt $attempt): bool
    {
        if (! self::isOverdue($attempt)) {
            return false;
        }

        $this->forceSubmit($attempt);

        return true;
    }

    /**
     * Keep the answers given so far, without submitting.
     *
     * @param  array<int|string, mixed>  $answers  keyed by question id
     */
    public function save(AssessmentAttempt $attempt, array $answers): AssessmentAttempt
    {
        $this->ensureCanAnswer($attempt);

        DB::transaction(function () use ($attempt, $answers) {
            foreach ($attempt->assessment->questions as $question) {
                if (! array_key_exists($question->id, $answers) && ! array_key_exists((string) $question->id, $answers)) {
                    continue;
                }

                AssessmentAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    ['answer_json' => ['value' => $this->normalise($question, $answers[$question->id] ?? null)], 'score_awarded' => null],
                );
            }

            $attempt->update(['saved_at' => now()]);
        });

        return $attempt;
    }

    /**
     * The questions in the order this student sees them: shuffled per
     * student when the teacher chose it, always the same for one attempt.
     *
     * @return Collection<int, AssessmentQuestion>
     */
    public static function questionsFor(Assessment $assessment, ?AssessmentAttempt $attempt): Collection
    {
        $questions = $assessment->questions->values();

        if (! $assessment->shuffle_questions || $attempt === null) {
            return $questions;
        }

        return $questions->sortBy(fn (AssessmentQuestion $q) => crc32($attempt->id.':'.$q->id))->values();
    }

    /**
     * The order to show a multiple-choice question's options in; the values
     * sent back stay the original option numbers.
     *
     * @return list<int>
     */
    public static function optionOrder(Assessment $assessment, AssessmentQuestion $question, ?AssessmentAttempt $attempt): array
    {
        $order = array_keys($question->options());

        if ($assessment->shuffle_questions && $attempt !== null) {
            usort($order, fn (int $a, int $b) => crc32($attempt->id.':'.$question->id.':'.$a) <=> crc32($attempt->id.':'.$question->id.':'.$b));
        }

        return $order;
    }

    private function ensureCanAnswer(AssessmentAttempt $attempt): void
    {
        if ($attempt->status !== AttemptStatus::InProgress) {
            throw ValidationException::withMessages(['answers' => __('You have already submitted this quiz.')]);
        }

        $assessment = $attempt->assessment;
        $withinDeadline = $attempt->deadline_at !== null
            && $assessment->status === AssessmentStatus::Scheduled
            && ! self::isOverdue($attempt);

        if (! $withinDeadline && ! $assessment->isOpen()) {
            throw ValidationException::withMessages(['answers' => __('This quiz has closed.')]);
        }

        if (self::isOverdue($attempt)) {
            throw ValidationException::withMessages(['answers' => __('Your time is up.')]);
        }
    }

    /**
     * @param  array<int|string, mixed>  $answers  keyed by question id
     */
    public function submit(AssessmentAttempt $attempt, array $answers): AssessmentAttempt
    {
        $assessment = $attempt->assessment;
        $this->ensureCanAnswer($attempt);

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
     * Close an attempt that was started but not submitted (quiz closed or
     * time up): saved answers are marked, unanswered questions score 0.
     */
    public function forceSubmit(AssessmentAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $saved = $attempt->answers()->get()->keyBy('question_id');

            foreach ($attempt->assessment->questions as $question) {
                $value = $saved->get($question->id)?->answer_json['value'] ?? null;

                AssessmentAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    ['answer_json' => ['value' => $value], 'score_awarded' => $this->autoScore($question, $value)],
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
