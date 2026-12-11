<?php

namespace App\Domains\Grading\Enums;

enum ReportCardStatus: string
{
    case Generating = 'generating';
    case Ready = 'ready';
    case Published = 'published';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::Generating => 'slate',
            self::Ready => 'amber',
            self::Published => 'green',
            self::Failed => 'red',
        };
    }
}
