<?php

namespace App\Domains\People\Enums;

enum BehaviourKind: string
{
    case Praise = 'praise';
    case Concern = 'concern';

    public function label(): string
    {
        return match ($this) {
            self::Praise => __('Praise'),
            self::Concern => __('Concern'),
        };
    }

    public function color(): string
    {
        return $this === self::Praise ? 'green' : 'amber';
    }
}
