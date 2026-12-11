<?php

namespace App\Domains\Learning\Enums;

enum LessonProgressStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
