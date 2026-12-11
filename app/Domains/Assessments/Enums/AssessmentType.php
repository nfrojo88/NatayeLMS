<?php

namespace App\Domains\Assessments\Enums;

enum AssessmentType: string
{
    case Quiz = 'quiz';
    case Test = 'test';
    case Exam = 'exam';
    case Project = 'project';
    case Practical = 'practical';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
