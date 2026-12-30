<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleReplacementResultPart extends Model
{
    protected $fillable = [
        'schedule_replacement_result_id',
        'is_customer_part',
        'part_id',
        'part_code_snapshot',
        'part_name_snapshot',
        'warehouse_id',
        'warehouse_code_snapshot',
        'warehouse_name_snapshot',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'is_customer_part' => 'boolean',
            'quantity' => 'decimal:3',
        ];
    }

    /*
    | Relationships
    */

    public function result(): BelongsTo
    {
        return $this->belongsTo(
            ScheduleReplacementResult::class,
            'schedule_replacement_result_id'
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
}

