<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\MaintenanceStatus;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_code',
        'name',
        'type',
        'brand',
        'model',
        'registration_number',
        'status',
        'purchase_date',
        'notes',
        'current_kilometers',
        'customer_id',
        'driver_name',
        'driver_phone',
    ];

    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'purchase_date' => 'date',
        ];
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function hasActiveMaintenance(): bool
    {
        return $this->maintenanceRecords()
            ->where(
                'status',
                MaintenanceStatus::InProgress->value
            )
            ->exists();
    }

    public function syncMaintenanceStatus(): void
    {
        if ($this->hasActiveMaintenance()) {
            $this->update([
                'status' => VehicleStatus::Maintenance,
            ]);

            return;
        }

        if ($this->status === VehicleStatus::Maintenance) {
            $this->update([
                'status' => VehicleStatus::Active,
            ]);
        }
    }

    public function assetDefects(): HasMany
    {
        return $this->hasMany(AssetDefect::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VehicleAttachment::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
