<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleReplacementResult extends Model
{
    protected $fillable = [
        'schedule_replacement_id',
        'schedule_replacement_item_id',
        'item_name_snapshot',
        'is_completed',
        'other',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
        ];
    }

    /*
    | Relationships
    */

    public function scheduleReplacement(): BelongsTo
    {
        return $this->belongsTo(ScheduleReplacement::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            ScheduleReplacementItem::class,
            'schedule_replacement_item_id'
        );
    }

    public function parts(): HasMany
    {
        return $this->hasMany(
            ScheduleReplacementResultPart::class
        );
    }
}
