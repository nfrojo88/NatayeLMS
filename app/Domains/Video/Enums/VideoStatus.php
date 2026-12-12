<?php

namespace App\Domains\Video\Enums;

enum VideoStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Published => __('Published'),
            self::Blocked => __('Blocked'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Published => 'green',
            self::Blocked => 'red',
        };
    }
}
