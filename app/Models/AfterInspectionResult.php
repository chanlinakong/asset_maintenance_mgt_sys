<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AfterInspectionResult extends Model
{
    protected $fillable = [
        'after_inspection_id',
        'after_inspection_item_id',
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

    public function afterInspection(): BelongsTo
    {
        return $this->belongsTo(AfterInspection::class);
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(
            AfterInspectionItem::class,
            'after_inspection_item_id'
        );
    }

    public function parts(): HasMany
    {
        return $this->hasMany(
            AfterInspectionResultPart::class
        );
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(
            AfterInspectionAttachment::class,
            'after_inspection_result_id'
        )->latest();
    }
}
