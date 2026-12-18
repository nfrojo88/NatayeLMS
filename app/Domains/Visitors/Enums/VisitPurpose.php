<?php

namespace App\Domains\Visitors\Enums;

enum VisitPurpose: string
{
    case Meeting = 'meeting';
    case Parent = 'parent';
    case Delivery = 'delivery';
    case Maintenance = 'maintenance';
    case Official = 'official';
    case Interview = 'interview';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Meeting => __('Meeting'),
            self::Parent => __('Parent or family visit'),
            self::Delivery => __('Delivery'),
            self::Maintenance => __('Repairs or maintenance'),
            self::Official => __('Official visit or inspection'),
            self::Interview => __('Job interview'),
            self::Other => __('Other'),
        };
    }
}
