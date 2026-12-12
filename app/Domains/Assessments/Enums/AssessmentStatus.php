<?php

namespace App\Domains\Assessments\Enums;

/**
 * draft → scheduled (open to students) → completed (closed, marking) →
 * graded (marks final, count towards results) → published (students see marks).
 */
enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Graded = 'graded';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Scheduled => __('Scheduled'),
            self::Completed => __('Completed'),
            self::Graded => __('Graded'),
            self::Published => __('Published'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Scheduled => 'indigo',
            self::Completed => 'amber',
            self::Graded => 'green',
            self::Published => 'green',
        };
    }

    /**
     * Marks are final and count towards term results.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Graded, self::Published], true);
    }
}
