<?php

namespace App\Domains\Grading\Enums;

enum YearEndOutcome: string
{
    case Promoted = 'promoted';
    case Repeats = 'repeats';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Promoted => __('Promoted', [], $locale),
            self::Repeats => __('Repeats the grade', [], $locale),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Promoted => 'green',
            self::Repeats => 'amber',
        };
    }
}
