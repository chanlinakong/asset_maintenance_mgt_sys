<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AfterInspectionItem extends Model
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

    public function results(): HasMany
    {
        return $this->hasMany(
            AfterInspectionResult::class,
            'after_inspection_item_id'
        );
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}