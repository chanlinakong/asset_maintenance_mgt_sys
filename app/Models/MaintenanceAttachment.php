<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_record_id',
        'maintenance_visit_id',
        'maintenance_record_defect_id',
        'repair_work_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'attachment_type',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function maintenanceRecord(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceVisit::class,
            'maintenance_visit_id'
        );
    }

    public function recordDefect(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceRecordDefect::class,
            'maintenance_record_defect_id'
        );
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function repairWork(): BelongsTo
    {
        return $this->belongsTo(
            MaintenanceRepairWork::class,
            'repair_work_id'
        );
    }
}
