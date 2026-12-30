<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryTransactionItem extends Model
{
    public const ADJUSTMENT_INCREASE = 'increase';
    public const ADJUSTMENT_DECREASE = 'decrease';
    protected $fillable = [
        'inventory_transaction_id',
        'part_id',
        'related_transaction_item_id',
        'reversal_of_item_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'notes',
        'adjustment_direction',
        'adjustment_reason',
        'maintenance_part_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    // Original issue item, when this item represents a return.
    public function relatedTransactionItem(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'related_transaction_item_id'
        );
    }

    // Return items that reference this original item.
    public function relatedItems(): HasMany
    {
        return $this->hasMany(
            self::class,
            'related_transaction_item_id'
        );
    }

    // FIFO layers created by this item.
    public function fifoLayers(): HasMany
    {
        return $this->hasMany(
            InventoryFifoLayer::class,
            'source_transaction_item_id'
        );
    }

    // FIFO allocations consumed by this item.
    public function fifoAllocations(): HasMany
    {
        return $this->hasMany(
            InventoryFifoAllocation::class
        );
    }

    public function returnAllocations(): HasMany
    {
        return $this->hasMany(
            InventoryFifoReturnAllocation::class,
            'return_transaction_item_id'
        );
    }

    public function reversalOfItem(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'reversal_of_item_id'
        );
    }

    public function reversedByItems(): HasMany
    {
        return $this->hasMany(
            self::class,
            'reversal_of_item_id'
        );
    }

    public function maintenancePart(): BelongsTo
    {
        return $this->belongsTo(MaintenancePart::class,  'maintenance_part_id');
    }
}


