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
        return match ($this) {
            self::Quiz => __('Quiz'),
            self::Test => __('Test'),
            self::Exam => __('Exam'),
            self::Project => __('Project'),
            self::Practical => __('Practical'),
        };
    }
}
