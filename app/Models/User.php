<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Enums\UserRole;
use App\Models\MaintenanceAudit;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'password', 'role', 'avatar_path', 'is_active',])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function maintenanceAudits(): HasMany
    {
        return $this->hasMany(MaintenanceAudit::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class, 'inspected_by');
    }

    public function inspectionReviews(): HasMany
    {
        return $this->hasMany(InspectionReview::class, 'reviewer_id');
    }

    public function inspectionAttachments(): HasMany
    {
        return $this->hasMany(InspectionAttachment::class, 'uploaded_by');
    }

    public function performedScheduleReplacements(): HasMany
    {
        return $this->hasMany(ScheduleReplacement::class, 'performed_by');
    }

    public function reviewedScheduleReplacements(): HasMany
    {
        return $this->hasMany(ScheduleReplacement::class, 'reviewed_by');
    }
}
