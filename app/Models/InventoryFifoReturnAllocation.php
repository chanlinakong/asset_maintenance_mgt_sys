<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryFifoReturnAllocation extends Model
{
    protected $fillable = [
        'return_transaction_item_id',
        'original_fifo_allocation_id',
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

    public function returnTransactionItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryTransactionItem::class,
            'return_transaction_item_id'
        );
    }

    public function originalFifoAllocation(): BelongsTo
    {
        return $this->belongsTo(
            InventoryFifoAllocation::class,
            'original_fifo_allocation_id'
        );
    }
}
