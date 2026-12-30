<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryFifoLayer extends Model
{
    protected $fillable = [
        'warehouse_id',
        'part_id',
        'source_transaction_item_id',
        'source_fifo_layer_id',
        'received_at',
        'original_quantity',
        'remaining_quantity',
        'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'original_quantity' => 'decimal:3',
            'remaining_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function sourceTransactionItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryTransactionItem::class,
            'source_transaction_item_id'
        );
    }

    // The original FIFO layer, if this layer came from
    // a return or warehouse transfer.
    public function sourceFifoLayer(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'source_fifo_layer_id'
        );
    }

    public function derivedLayers(): HasMany
    {
        return $this->hasMany(
            self::class,
            'source_fifo_layer_id'
        );
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            InventoryFifoAllocation::class
        );
    }

    public function scopeAvailable($query)
    {
        return $query->where('remaining_quantity', '>', 0);
    }

    public function scopeForWarehouse($query, int $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    public function scopeForPart($query, int $partId)
    {
        return $query->where('part_id', $partId);
    }
}

