<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AfterInspection extends Model
{
    public const ASSET_TYPE_VEHICLE = 'vehicle';
    public const ASSET_TYPE_CRANE = 'crane';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_APPROVED = 'approved';

    protected $fillable = [
        'after_inspection_no',
        'inspection_id',
        'asset_type',
        'vehicle_id',
        'crane_id',
        'performed_by',
        'performed_at',
        'status',
        'general_notes',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'inventory_posted_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'inventory_posted_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function crane(): BelongsTo
    {
        return $this->belongsTo(Crane::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(AfterInspectionResult::class);
    }

    public function isVehicleInspection(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_VEHICLE;
    }

    public function isCraneInspection(): bool
    {
        return $this->asset_type === self::ASSET_TYPE_CRANE;
    }

    /**
     * Return the selected asset model.
     */
    public function getAssetAttribute(): Vehicle|Crane|null
    {
        return $this->isVehicleInspection()
            ? $this->vehicle
            : ($this->isCraneInspection() ? $this->crane : null);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_RETURNED,
        ], true);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(
            \App\Models\InventoryTransaction::class,
            'after_inspection_id'
        );
    }
}