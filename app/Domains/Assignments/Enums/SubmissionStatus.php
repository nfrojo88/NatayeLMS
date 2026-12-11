<?php

namespace App\Domains\Assignments\Enums;

enum SubmissionStatus: string
{
    case Submitted = 'submitted';
    case Late = 'late';
    case Graded = 'graded';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
