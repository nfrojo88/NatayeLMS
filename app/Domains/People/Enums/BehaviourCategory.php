<?php

namespace App\Domains\People\Enums;

enum BehaviourCategory: string
{
    case Effort = 'effort';
    case Participation = 'participation';
    case Kindness = 'kindness';
    case Leadership = 'leadership';
    case Respect = 'respect';
    case Punctuality = 'punctuality';
    case Homework = 'homework';
    case Disruption = 'disruption';
    case Uniform = 'uniform';
    case Other = 'other';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Effort => __('Effort', [], $locale),
            self::Participation => __('Taking part in class', [], $locale),
            self::Kindness => __('Kindness and helping others', [], $locale),
            self::Leadership => __('Leadership', [], $locale),
            self::Respect => __('Respect', [], $locale),
            self::Punctuality => __('Being on time', [], $locale),
            self::Homework => __('Homework', [], $locale),
            self::Disruption => __('Disrupting the class', [], $locale),
            self::Uniform => __('Uniform', [], $locale),
            self::Other => __('Other', [], $locale),
        };
    }
}
