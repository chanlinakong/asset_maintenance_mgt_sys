<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\MaintenanceStatus;

class Crane extends Model
{
    use SoftDeletes;

    public const TYPE_FCC = 'FCC';
    public const TYPE_TCC = 'TCC';

    public const CRANE_TYPES = [
        self::TYPE_FCC,
        self::TYPE_TCC,
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_OUT_OF_SERVICE = 'out_of_service';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_MAINTENANCE,
        self::STATUS_OUT_OF_SERVICE,
    ];

    protected $fillable = [
        'customer_id',
        'crane_code',
        'crane_type',
        'crane_name',
        'manufacturer',
        'model',
        'serial_number',
        'installation_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'installation_date' => 'date',
        ];
    }

    /*
    | Relationships
    */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function defects(): HasMany
    {
        return $this->hasMany(AssetDefect::class);
    }

    public function afterInspections(): HasMany
    {
        return $this->hasMany(AfterInspection::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function syncMaintenanceStatus(): void
    {
        // Never automatically reactivate an out-of-service crane.
        if ($this->status === self::STATUS_OUT_OF_SERVICE) {
            return;
        }

        $hasActiveMaintenance = $this->maintenanceRecords()
            ->whereIn('status', [
                MaintenanceStatus::Pending->value,
                MaintenanceStatus::InProgress->value,
            ])
            ->exists();

        $this->update([
            'status' => $hasActiveMaintenance
                ? self::STATUS_MAINTENANCE
                : self::STATUS_ACTIVE,
        ]);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CraneAttachment::class);
    }

    public function scheduleReplacements(): HasMany
    {
        return $this->hasMany(ScheduleReplacement::class);
    }
}
