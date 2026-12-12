<?php

namespace App\Domains\Assignments\Enums;

enum SubmissionStatus: string
{
    case Submitted = 'submitted';
    case Late = 'late';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => __('Submitted'),
            self::Late => __('Late'),
            self::Graded => __('Graded'),
        };
    }
}
