<?php

namespace App\Domains\Video\Enums;

enum VideoProvider: string
{
    case Upload = 'upload';
    case YouTube = 'youtube';

    public function label(): string
    {
        return match ($this) {
            self::Upload => __('Uploaded file'),
            self::YouTube => 'YouTube',
        };
    }
}
