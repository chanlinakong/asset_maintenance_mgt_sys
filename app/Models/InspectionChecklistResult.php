<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionChecklistResult extends Model
{
    public const RESULT_NORMAL = 'N';
    public const RESULT_URGENT_FIX = 'UF';
    public const RESULT_NEED_FIXING = 'NF';
    public const RESULT_NEED_ADJUST = 'NA';
    public const RESULT_ADDED = 'Ad';
    public const RESULT_TIGHTENED = 'T';

    // Crane-specific result.
    public const RESULT_CLEANED = 'C';

    // Vehicle result codes.
    public const RESULT_CODES = [
        self::RESULT_NORMAL,
        self::RESULT_URGENT_FIX,
        self::RESULT_NEED_FIXING,
        self::RESULT_NEED_ADJUST,
        self::RESULT_ADDED,
        self::RESULT_TIGHTENED,
    ];

    // FCC and TCC result codes.
    public const CRANE_RESULT_CODES = [
        ...self::RESULT_CODES,
        self::RESULT_CLEANED,
    ];

    public const REPAIR_REQUIRED_RESULTS = [
        self::RESULT_URGENT_FIX,
        self::RESULT_NEED_FIXING,
        self::RESULT_NEED_ADJUST,
    ];

    protected $fillable = [
        'inspection_id',
        'defect_type_id',
        'title_snapshot',
        'result_code',

        // Vehicle responses
        'is_left',
        'is_right',

        // Crane responses
        'is_correct',
        'is_incorrect',

        'note',
    ];

    protected function casts(): array
    {
        return [
            'is_left' => 'boolean',
            'is_right' => 'boolean',
            'is_correct' => 'boolean',
            'is_incorrect' => 'boolean',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function defectType(): BelongsTo
    {
        return $this->belongsTo(DefectType::class);
    }

    public function requiresRepair(): bool
    {
        return in_array(
            $this->result_code,
            self::REPAIR_REQUIRED_RESULTS,
            true
        );
    }
}