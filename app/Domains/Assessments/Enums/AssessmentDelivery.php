<?php

namespace App\Domains\Assessments\Enums;

enum AssessmentDelivery: string
{
    case Paper = 'paper';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Paper => __('Paper'),
            self::Online => __('Online'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Paper => 'Marks entered by the teacher (paper exam, project, practical)',
            self::Online => 'Online quiz taken by students in the app',
        };
    }
}
