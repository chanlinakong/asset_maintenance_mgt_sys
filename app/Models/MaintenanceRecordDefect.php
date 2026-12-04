<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceRecordDefect extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_record_id',
        'asset_defect_id',
        'remarks',
        'repair_outcome',
        'outcome_remarks',
        'outcome_recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'outcome_recorded_at' => 'datetime',
        ];
    }

    //mark as in_progress if repair_outcome is null when creating a new record at the start of fixing a defect
    protected static function booted(): void
    {
        static::creating(function (MaintenanceRecordDefect $recordDefect) {
            if ($recordDefect->getAttribute('repair_outcome') === null) {
                $recordDefect->setAttribute('repair_outcome', 'in_progress');
            }
        });
    }

    public function maintenanceRecord(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class);
    }

    public function assetDefect(): BelongsTo
    {
        return $this->belongsTo(AssetDefect::class);
    }

    public function repairWorks(): HasMany
    {
        return $this->hasMany(MaintenanceRepairWork::class);
    }

    public function repairWorksForVisit(int $visitId): HasMany
    {
        return $this->repairWorks()
            ->where('maintenance_visit_id', $visitId);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class)
            ->latest();
    }
}
