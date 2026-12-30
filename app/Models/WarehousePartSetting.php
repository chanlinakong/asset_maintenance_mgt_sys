<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehousePartSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'part_id',
        'minimum_stock',
        'maximum_stock',
        'reorder_level',
        'reorder_quantity',
        'lead_time_days',
    ];

    protected function casts(): array
    {
        return [
            'minimum_stock' => 'decimal:3',
            'maximum_stock' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'reorder_quantity' => 'decimal:3',
            'lead_time_days' => 'integer',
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
}
