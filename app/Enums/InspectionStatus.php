<?php

namespace App\Enums;

enum InspectionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Accepted = 'accepted';
    case MaintenanceRequired = 'maintenance_required';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::Returned => 'Returned',
            self::Accepted => 'Accepted',
            self::MaintenanceRequired => 'Maintenance Required',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [
            self::Draft,
            self::Returned,
        ], true);
    }

    public function isReviewable(): bool
    {
        return $this === self::Submitted;
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Accepted,
            self::MaintenanceRequired,
        ], true);
    }
}