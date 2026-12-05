<?php

namespace App\Models;

use App\Enums\InspectionDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionReview extends Model
{
    protected $fillable = [
        'inspection_id',
        'reviewer_id',
        'decision',
        'remark',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => InspectionDecision::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}