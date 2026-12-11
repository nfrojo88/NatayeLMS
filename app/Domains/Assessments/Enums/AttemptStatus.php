<?php

namespace App\Domains\Assessments\Enums;

enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Marked = 'marked';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
