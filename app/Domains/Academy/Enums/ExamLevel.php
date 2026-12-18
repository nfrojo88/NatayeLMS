<?php

namespace App\Domains\Academy\Enums;

/**
 * The national exams Nataye Academy prepares students for (Decision #112).
 */
enum ExamLevel: string
{
    case Grade6 = 'grade_6';
    case Grade8 = 'grade_8';
    case Grade12 = 'grade_12';

    public function label(): string
    {
        return match ($this) {
            self::Grade6 => __('Grade 6 exam'),
            self::Grade8 => __('Grade 8 regional exam'),
            self::Grade12 => __('Grade 12 national exam'),
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Grade6 => __('Grade 6'),
            self::Grade8 => __('Grade 8'),
            self::Grade12 => __('Grade 12'),
        };
    }
}
