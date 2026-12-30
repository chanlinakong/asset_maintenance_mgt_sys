<?php

namespace App\Models;

use App\Enums\InspectionStatus;
use App\Enums\InspectionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Inspection extends Model
{
    public const ASSET_TYPE_VEHICLE = 'vehicle';
    public const ASSET_TYPE_CRANE = 'crane';

    protected $fillable = [
        'inspection_no',
        'asset_type',
        'vehicle_id',
        'crane_id',
        'inspected_by',
        'inspection_date',
        'current_kilometers',
        'inspection_type',
        'status',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'current_kilometers' => 'integer',
            'inspection_type' => InspectionType::class,
            'status' => InspectionStatus::class,
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function crane(): BelongsTo
    {
        return $this->belongsTo(Crane::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(InspectionFinding::class);
    }

    public function checklistResults(): HasMany
    {
        return $this->hasMany(InspectionChecklistResult::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(InspectionReview::class)
            ->latest('reviewed_at');
    }

    public function latestReview(): HasOne
    {
        return $this->hasOne(InspectionReview::class)
            ->latestOfMany('reviewed_at');
    }

    public function maintenanceRecord(): HasOne
    {
        return $this->hasOne(
            MaintenanceRecord::class,
            'source_inspection_id'
        );
    }

    public function isVehicleInspection(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_VEHICLE;
    }

    public function isCraneInspection(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_CRANE;
    }

    public function asset()
    {
        return $this->isCraneInspection()
            ? $this->crane
            : $this->vehicle;
    }

    public function afterInspections(): HasMany
    {
        return $this->hasMany(AfterInspection::class);
    }

    public function scheduleReplacements(): HasMany
    {
        return $this->hasMany(ScheduleReplacement::class);
    }
}
