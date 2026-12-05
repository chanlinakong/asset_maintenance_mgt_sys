<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DefectType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function assetDefects(): HasMany
    {
        return $this->hasMany(AssetDefect::class);
    }

    public function inspectionFindings(): HasMany
    {
        return $this->hasMany(InspectionFinding::class);
    }
}
