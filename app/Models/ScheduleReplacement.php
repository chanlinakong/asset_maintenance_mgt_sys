<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleReplacement extends Model
{
    public const ASSET_TYPE_VEHICLE = 'vehicle';
    public const ASSET_TYPE_CRANE = 'crane';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'inspection_id',
        'performed_by',
        'performed_at',
        'status',
        'general_notes',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'inventory_posted_at',
        'schedule_replacement_no',
        'asset_type',
        'vehicle_id',
        'crane_id',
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

    /*
    | Relationships
    */

    public function isEditable(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_RETURNED,
        ], true) && $this->inventory_posted_at === null;
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function crane(): BelongsTo
    {
        return $this->belongsTo(Crane::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ScheduleReplacementResult::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'schedule_replacement_id'
        );
    }
}
