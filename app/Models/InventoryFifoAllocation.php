<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryFifoAllocation extends Model
{
    protected $fillable = [
        'inventory_transaction_item_id',
        'inventory_fifo_layer_id',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function transactionItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryTransactionItem::class,
            'inventory_transaction_item_id'
        );
    }

    public function fifoLayer(): BelongsTo
    {
        return $this->belongsTo(
            InventoryFifoLayer::class,
            'inventory_fifo_layer_id'
        );
    }

    public function returnAllocations(): HasMany
    {
        return $this->hasMany(
            InventoryFifoReturnAllocation::class,
            'original_fifo_allocation_id'
        );
    }
}

