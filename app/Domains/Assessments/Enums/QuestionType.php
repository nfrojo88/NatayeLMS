<?php

namespace App\Domains\Assessments\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => __('Multiple choice'),
            self::TrueFalse => __('True false'),
            self::ShortAnswer => __('Short answer'),
        };
    }
}
