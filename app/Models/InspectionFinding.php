<?php

namespace App\Models;

use App\Enums\InspectionSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionFinding extends Model
{
    protected $fillable = [
        'inspection_id',
        'asset_defect_id',
        'defect_type_id',
        'recurrence_of_defect_id',
        'defect_source',
        'title',
        'description',
        'before_description',
        'severity',
        'inspector_note',
        'recommendation',
        'requires_maintenance',
    ];

    protected function casts(): array
    {
        return [
            'severity' => InspectionSeverity::class,
            'requires_maintenance' => 'boolean',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function assetDefect(): BelongsTo
    {
        return $this->belongsTo(AssetDefect::class);
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(DefectType::class);
    }

    public function previousDefect(): BelongsTo
    {
        return $this->belongsTo(
            AssetDefect::class,
            'recurrence_of_defect_id'
        );
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(InspectionAttachment::class);
    }
}