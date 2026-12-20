<?php

namespace App\Domains\Assessments\Actions;

use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\QuestionType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\AssessmentQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Questions of an online quiz. They can be changed only while the quiz is a
 * draft; the quiz's maximum score is the sum of the question points.
 */
class SaveQuestion
{
    /**
     * @param  array{question_type: string, question_text: string, points: float|string, options?: list<string|null>, correct?: string|int|null, accepted?: string|null, explanation?: string|null}  $data
     */
    public function handle(Assessment $assessment, array $data, ?AssessmentQuestion $question = null): AssessmentQuestion
    {
        $this->ensureDraft($assessment);

        $type = QuestionType::from($data['question_type']);
        [$options, $key] = $this->optionsAndKey($type, $data);

        return DB::transaction(function () use ($assessment, $data, $question, $type, $options, $key) {
            $question ??= new AssessmentQuestion([
                'assessment_id' => $assessment->id,
                'sequence' => (int) $assessment->questions()->max('sequence') + 1,
            ]);

            $question->fill([
                'question_type' => $type,
                'question_text' => $data['question_text'],
                'points' => $data['points'],
                'options_json' => $options,
                'answer_key_json' => $key,
                'explanation' => filled($data['explanation'] ?? null) ? trim($data['explanation']) : null,
            ])->save();

            $this->syncMaxScore($assessment);

            return $question;
        });
    }

    public function delete(Assessment $assessment, AssessmentQuestion $question): void
    {
        $this->ensureDraft($assessment);

        DB::transaction(function () use ($assessment, $question) {
            $question->delete();
            $this->syncMaxScore($assessment);
        });
    }

    private function ensureDraft(Assessment $assessment): void
    {
        if (! $assessment->isOnline()) {
            throw ValidationException::withMessages(['question_text' => __('Only online quizzes have questions.')]);
        }

        if ($assessment->status !== AssessmentStatus::Draft) {
            throw ValidationException::withMessages(['question_text' => __('Questions can only be changed while the quiz is a draft.')]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: list<string>|null, 1: array<string, mixed>}
     */
    private function optionsAndKey(QuestionType $type, array $data): array
    {
        return match ($type) {
            QuestionType::MultipleChoice => $this->multipleChoice($data),
            QuestionType::TrueFalse => [null, ['correct' => filter_var($data['correct'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                ?? throw ValidationException::withMessages(['correct' => __('Choose the correct answer.')])]],
            QuestionType::ShortAnswer => [null, ['accepted' => collect(explode('|', (string) ($data['accepted'] ?? '')))
                ->map(fn ($a) => trim($a))->filter()->values()->all()]],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: list<string>, 1: array{correct: int}}
     */
    private function multipleChoice(array $data): array
    {
        $options = [];
        $correct = null;

        foreach (($data['options'] ?? []) as $index => $text) {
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

        return [$options, ['correct' => $correct]];
    }

    private function syncMaxScore(Assessment $assessment): void
    {
        $assessment->update(['max_score' => (float) $assessment->questions()->sum('points')]);
    }
}
