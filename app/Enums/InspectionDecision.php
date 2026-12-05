<?php

namespace App\Enums;

enum InspectionDecision: string
{
    case Returned = 'returned';
    case Accepted = 'accepted';
    case MaintenanceRequired = 'maintenance_required';

    public function label(): string
    {
        return match ($this) {
            self::Returned => 'Return for Correction',
            self::Accepted => 'Accept Inspection',
            self::MaintenanceRequired => 'Maintenance Required',
        };
    }

    public function resultingStatus(): InspectionStatus
    {
        return match ($this) {
            self::Returned => InspectionStatus::Returned,
            self::Accepted => InspectionStatus::Accepted,
            self::MaintenanceRequired => InspectionStatus::MaintenanceRequired,
        };
    }
}