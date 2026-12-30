<?php

namespace App\Models;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\MaintenanceVisit;

class MaintenanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_id',
        'crane_id',
        'title',
        'description',
        'type',
        'status',
        'reported_at',
        'started_at',
        'completed_at',
        'cost',
        'service_kilometers',
        'service_provider',
        'notes',
        'maintenance_schedule_id',
        'parts_cost',
        'labor_cost',
        'other_cost',
        'source_inspection_id',
        'customer_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'status' => MaintenanceStatus::class,

            'reported_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',

            'cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'labor_cost' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'service_kilometers' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(
            MaintenanceAudit::class
        )->latest();
    }

    public function maintenanceSchedule(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceSchedule::class
        );
    }

    public function maintenanceParts(): HasMany
    {
        return $this->hasMany(
            MaintenancePart::class,
            'maintenance_record_id'
        );
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(
            MaintenanceAttachment::class
        )->latest();
    }

    public function recordDefects(): HasMany
    {
        return $this->hasMany(MaintenanceRecordDefect::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(MaintenanceVisit::class)
            ->orderBy('visit_number');
    }

    public function sourceInspection(): BelongsTo
    {
        return $this->belongsTo(
            Inspection::class,
            'source_inspection_id'
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function crane(): BelongsTo
    {
        return $this->belongsTo(Crane::class);
    }
}
