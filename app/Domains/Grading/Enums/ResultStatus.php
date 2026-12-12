<?php

namespace App\Domains\Grading\Enums;

enum ResultStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Approved => __('Approved'),
            self::Published => __('Published'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Approved => 'amber',
            self::Published => 'green',
        };
    }
}
