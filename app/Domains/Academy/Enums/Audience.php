<?php

namespace App\Domains\Academy\Enums;

/**
 * Who a plan or subscription is for: a whole school, or one student.
 */
enum Audience: string
{
    case School = 'school';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::School => __('Whole school'),
            self::Student => __('One student'),
        };
    }
}
