<?php

namespace App\Domains\Video\Enums;

enum VideoStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Blocked = 'blocked';

    public function label(): string
    {
        return ucfirst($this->value);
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
