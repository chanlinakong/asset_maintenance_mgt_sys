<?php

namespace App\Enums;

enum InspectionType: string
{
    case Weekly = 'weekly';
    case ThreeMonths = 'three_months';
    case SixMonths = 'six_months';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Weekly',
            self::ThreeMonths => '3 Months',
            self::SixMonths => '6 Months',
            self::Yearly => 'Yearly',
        };
    }
}