<?php

namespace App\Domains\Learning\Enums;

enum LiveLessonMode: string
{
    case Online = 'online';
    case Classroom = 'classroom';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online'),
            self::Classroom => __('In a room'),
        };
    }
}
