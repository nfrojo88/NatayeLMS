<?php

namespace App\Domains\Assessments\Enums;

enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Marked = 'marked';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => __('In progress'),
            self::Submitted => __('Submitted'),
            self::Marked => __('Marked'),
        };
    }
}
