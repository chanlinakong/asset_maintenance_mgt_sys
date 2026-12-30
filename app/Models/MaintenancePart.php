<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePart extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_record_id',
        'maintenance_repair_work_id',

        'part_id',
        'source',
        'warehouse_id',

        'part_name',
        'part_code',
        'unit',

        'quantity',
        'unit_cost',
        'total_cost',

        'sale_unit_price',
        'sale_total',

        'inventory_transaction_item_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'sale_unit_price' => 'decimal:2',
            'sale_total' => 'decimal:2',
        ];
    }

    public function maintenanceRecord(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class);
    }

    public function repairWork(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceRepairWork::class,
            'maintenance_repair_work_id'
        );
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inventoryTransactionItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryTransactionItem::class,
            'inventory_transaction_item_id'
        );
    }

    public function isIssued(): bool
    {
        return $this->inventory_transaction_item_id !== null;
    }

    public function isCompanyOwned(): bool
    {
        return $this->source === 'company';
    }

    public function isCustomerSupplied(): bool
    {
        return $this->source === 'customer';
    }
}
