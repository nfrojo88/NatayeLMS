<?php

namespace App\Domains\Assessments\Enums;

enum AssessmentType: string
{
    case Quiz = 'quiz';
    case Test = 'test';
    case Exam = 'exam';
    case Project = 'project';
    case Practical = 'practical';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Quiz => __('Quiz', [], $locale),
            self::Test => __('Test', [], $locale),
            self::Exam => __('Exam', [], $locale),
            self::Project => __('Project', [], $locale),
            self::Practical => __('Practical', [], $locale),
        };
    }
}
