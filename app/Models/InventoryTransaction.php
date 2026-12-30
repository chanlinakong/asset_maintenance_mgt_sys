<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryTransaction extends Model
{
    public const TYPE_RECEIPT = 'receipt';
    public const TYPE_ISSUE = 'issue';
    public const TYPE_RETURN = 'return';
    public const TYPE_ADJUSTMENT = 'adjustment';
    public const TYPE_TRANSFER = 'transfer';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_POSTED = 'posted';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'transaction_number',
        'transaction_type',
        'status',
        'warehouse_id',
        'related_warehouse_id',
        'transaction_date',
        'reference_number',
        'reversal_of_id',
        'reversal_reason',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
        'maintenance_visit_id',
        'after_inspection_id',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryTransactionItem::class, 'inventory_transaction_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function relatedWarehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'related_warehouse_id'
        )->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'reversal_of_id'
        );
    }

    public function reversedBy(): HasOne
    {
        return $this->hasOne(
            self::class,
            'reversal_of_id'
        );
    }

    public function scopePosted($query)
    {
        return $query->where('status', self::STATUS_POSTED);
    }
    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function maintenanceVisit(): BelongsTo
    {
        return $this->belongsTo(MaintenanceVisit::class, 'maintenance_visit_id');
    }

    public function afterInspection()
    {
        return $this->belongsTo(
            \App\Models\AfterInspection::class,
            'after_inspection_id'
        );
    }

    public function scheduleReplacement(): BelongsTo
    {
        return $this->belongsTo(ScheduleReplacement::class);
    }
}
