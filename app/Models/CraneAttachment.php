<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CraneAttachment extends Model
{
    protected $fillable = [
        'crane_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    public function crane(): BelongsTo
    {
        return $this->belongsTo(Crane::class);
    }
}