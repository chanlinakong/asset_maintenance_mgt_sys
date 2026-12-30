<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AfterInspectionAttachment extends Model
{
    public const TYPE_BEFORE = 'before';
    public const TYPE_DURING = 'during';
    public const TYPE_AFTER = 'after';
    public const TYPE_INVOICE = 'invoice';
    public const TYPE_REPORT = 'report';
    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_BEFORE,
        self::TYPE_DURING,
        self::TYPE_AFTER,
        self::TYPE_INVOICE,
        self::TYPE_REPORT,
        self::TYPE_OTHER,
    ];

    protected $fillable = [
        'after_inspection_result_id',
        'uploaded_by',
        'upload_token',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'attachment_type',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(
            AfterInspectionResult::class,
            'after_inspection_result_id'
        );
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isTemporary(): bool
    {
        return $this->after_inspection_result_id === null;
    }
}
