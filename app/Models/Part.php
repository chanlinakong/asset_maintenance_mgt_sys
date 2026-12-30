<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'part_code',
        'name',
        'default_unit_cost',
        'default_sale_price',
        'stock_quantity',
        'is_active',
        'notes',
        'category_id',
        'unit_id',
        'barcode',
        'is_stock_tracked',
        'part_type_id',
    ];

    protected function casts(): array
    {
        return [
            'default_unit_cost' => 'decimal:2',
            'default_sale_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
            'is_stock_tracked' => 'boolean',
        ];
    }

    public function maintenanceParts(): HasMany
    {
        return $this->hasMany(MaintenancePart::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PartCategory::class, 'category_id');
    }

    public function partUnit(): BelongsTo
    {
        return $this->belongsTo(PartUnit::class, 'unit_id');
    }

    public function partType(): BelongsTo
    {
        return $this->belongsTo(PartType::class, 'part_type_id');
    }

    public function warehousePartSettings(): HasMany
    {
        return $this->hasMany(WarehousePartSetting::class);
    }

    public function inventoryTransactionItems(): HasMany
    {
        return $this->hasMany(InventoryTransactionItem::class);
    }

    public function fifoLayers(): HasMany
    {
        return $this->hasMany(InventoryFifoLayer::class);
    }

    public function scheduleReplacementResultParts(): HasMany
    {
        return $this->hasMany(ScheduleReplacementResultPart::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PartAttachment::class);
    }
}
