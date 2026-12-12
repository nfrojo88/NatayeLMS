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
        return match ($this) {
            self::Generating => __('Generating'),
            self::Ready => __('Ready'),
            self::Published => __('Published'),
            self::Failed => __('Failed'),
        };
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
