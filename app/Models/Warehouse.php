<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'warehouse_code',
        'name',
        'address',
        'manager_name',
        'phone',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function partSettings(): HasMany
    {
        return $this->hasMany(WarehousePartSetting::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'warehouse_id'
        );
    }

    public function relatedInventoryTransactions(): HasMany
    {
        return $this->hasMany(
            InventoryTransaction::class,
            'related_warehouse_id'
        );
    }

    public function fifoLayers(): HasMany
    {
        return $this->hasMany(InventoryFifoLayer::class);
    }

    public function scheduleReplacementResultParts(): HasMany
    {
        return $this->hasMany(ScheduleReplacementResultPart::class);
    }
}
