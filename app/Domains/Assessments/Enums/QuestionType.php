<?php

namespace App\Domains\Assessments\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
