<?php

namespace App\Domains\Learning;

use App\Domains\Learning\Actions\RecordLessonProgress;
use App\Domains\Learning\Models\Lesson;
use App\Domains\Learning\Models\LessonCheckResult;
use App\Domains\Learning\Models\LessonQuestion;
use App\Domains\People\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Check your understanding" at the end of a lesson (Decision #121): a few
 * multiple-choice questions the student answers after reading or watching.
 * Feedback is instant, they can try again, the best score is kept, and
 * passing completes the lesson. Checks do not count towards term results.
 */
class LessonCheck
{
    public const PASS_PERCENT = 70;

    public const MAX_QUESTIONS = 20;

    public function __construct(private readonly RecordLessonProgress $progress) {}

    /**
     * @param  array{question_text: string, options: list<string|null>, correct: int|string|null, explanation?: string|null}  $data
     */
    public function addQuestion(Lesson $lesson, array $data): LessonQuestion
    {
        if ($lesson->questions()->count() >= self::MAX_QUESTIONS) {
            throw ValidationException::withMessages(['question_text' => __('A lesson check can have at most :count questions.', ['count' => self::MAX_QUESTIONS])]);
        }

        $options = [];
        $correct = null;
        foreach ($data['options'] as $index => $text) {
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }
            if ((string) $index === (string) ($data['correct'] ?? '')) {
                $correct = count($options);
            }
            $options[] = $text;
        }

        if (count($options) < 2) {
            throw ValidationException::withMessages(['options' => __('Give at least two choices.')]);
        }

        if ($correct === null) {
            throw ValidationException::withMessages(['correct' => __('Mark which choice is correct.')]);
        }

        return LessonQuestion::create([
            'lesson_id' => $lesson->id,
            'question_text' => trim($data['question_text']),
            'options_json' => $options,
            'correct_option' => $correct,
            'explanation' => filled($data['explanation'] ?? null) ? trim((string) $data['explanation']) : null,
            'sequence' => (int) $lesson->questions()->max('sequence') + 1,
        ]);
    }

    /**
     * Mark the student's answers, keep the best score and complete the lesson
     * on a pass.
     *
     * @param  array<int|string, mixed>  $answers  chosen option index keyed by question id
     */
    public function take(Lesson $lesson, Student $student, array $answers): LessonCheckResult
    {
        $questions = $lesson->questions()->get();

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['answers' => __('This lesson has no check.')]);
        }

        $chosen = [];
        $score = 0;
        foreach ($questions as $question) {
            $value = $answers[$question->id] ?? null;
            $value = is_numeric($value) && isset($question->options()[(int) $value]) ? (int) $value : null;
            $chosen[(string) $question->id] = $value;
            if ($value !== null && $value === $question->correct_option) {
                $score++;
            }
        }

        if (collect($chosen)->filter(fn ($v) => $v !== null)->isEmpty()) {
            throw ValidationException::withMessages(['answers' => __('Answer at least one question.')]);
        }

        return DB::transaction(function () use ($lesson, $student, $questions, $chosen, $score) {
            $result = LessonCheckResult::firstOrNew(['lesson_id' => $lesson->id, 'student_id' => $student->id]);
            $total = $questions->count();
            $passed = $score * 100 >= self::PASS_PERCENT * $total;

            $result->fill([
                'score' => $score,
                'total' => $total,
                'best_score' => max($score, $result->exists && $result->total === $total ? $result->best_score : 0),
                'attempts' => ($result->attempts ?? 0) + 1,
                'answers_json' => $chosen,
                'passed_at' => $result->passed_at ?? ($passed ? now() : null),
                'last_taken_at' => now(),
            ])->save();

            if ($passed) {
                $this->progress->completed($lesson, $student);
            }

            return $result;
        });
    }

    public static function passed(?LessonCheckResult $result): bool
    {
        return $result?->passed_at !== null;
    }

    /**
     * How students did on each question (latest answers), for the teacher.
     *
     * @return array{tried: int, passed: int, average: int|null, questions: Collection<int, array{answered: int, correct: int}>}
     */
    public function stats(Lesson $lesson): array
    {
        $results = LessonCheckResult::where('lesson_id', $lesson->id)->get();
        $questions = $lesson->questions()->get();

        return [
            'tried' => $results->count(),
            'passed' => $results->whereNotNull('passed_at')->count(),
            'average' => $results->isEmpty() ? null : (int) round($results->avg(fn (LessonCheckResult $r) => $r->bestPercent())),
            'questions' => $questions->mapWithKeys(function (LessonQuestion $question) use ($results) {
                $answers = $results->map(fn (LessonCheckResult $r) => $r->chosen($question->id))->filter(fn ($v) => $v !== null);

                return [$question->id => [
                    'answered' => $answers->count(),
                    'correct' => $answers->filter(fn ($v) => $v === $question->correct_option)->count(),
                ]];
            }),
        ];
    }
}
