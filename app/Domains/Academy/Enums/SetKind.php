<?php

namespace App\Domains\Academy\Enums;

/**
 * How a question set is practised (Decision #113).
 */
enum SetKind: string
{
    case Topic = 'topic';
    case Mock = 'mock';
    case PastPaper = 'past_paper';

    public function label(): string
    {
        return match ($this) {
            self::Topic => __('Practice by topic'),
            self::Mock => __('Mock exam'),
            self::PastPaper => __('Past paper'),
        };
    }

    /** Mock exams and past papers are sat against the clock. */
    public function isTimed(): bool
    {
        return $this !== self::Topic;
    }
}
