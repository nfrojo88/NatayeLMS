<?php

namespace App\Domains\Grading\Enums;

/**
 * The conduct (behaviour) grade on a report card, A to D.
 */
enum ConductGrade: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::A => __('Excellent', [], $locale),
            self::B => __('Very good', [], $locale),
            self::C => __('Good', [], $locale),
            self::D => __('Needs improvement', [], $locale),
        };
    }

    /** "A — Excellent"; report card PDFs pass 'en' (they are printed in English). */
    public function title(?string $locale = null): string
    {
        return $this->value.' — '.$this->label($locale);
    }
}
