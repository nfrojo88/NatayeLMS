<?php

namespace App\Domains\Assessments\Concerns;

use App\Domains\Assessments\Enums\QuestionType;

/**
 * Choices and the correct answer of a question with question_type,
 * options_json and answer_key_json: quiz questions and bank items.
 */
trait HasAnswerKey
{
    /**
     * @return list<string>
     */
    public function options(): array
    {
        return match ($this->question_type) {
            QuestionType::TrueFalse => ['True', 'False'],
            QuestionType::MultipleChoice => array_values($this->options_json ?? []),
            QuestionType::ShortAnswer => [],
        };
    }

    /**
     * The correct answer as text, for the review after marks are released.
     */
    public function correctText(): string
    {
        $key = $this->answer_key_json ?? [];

        return match ($this->question_type) {
            QuestionType::MultipleChoice => $this->options()[(int) ($key['correct'] ?? -1)] ?? '—',
            QuestionType::TrueFalse => ($key['correct'] ?? false) ? __('True') : __('False'),
            QuestionType::ShortAnswer => implode(' / ', $key['accepted'] ?? []) ?: '—',
        };
    }
}
