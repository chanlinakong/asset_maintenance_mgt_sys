<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleReplacementItem extends Model
{
    protected $fillable = [
        'name',
        'asset_type',
        'crane_type',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /*
    | Relationships
    */

    public function results(): HasMany
    {
        return $this->hasMany(
            ScheduleReplacementResult::class,
            'schedule_replacement_item_id'
        );
    }
}
