<?php

namespace App\Policies;

use App\Enums\InspectionStatus;
use App\Enums\UserRole;
use App\Models\Inspection;
use App\Models\User;

class InspectionPolicy
{
    // Determine whether the user is an administrator.
    private function isAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    //Determine whether the user is the inspector or an administrator.
    private function isInspectorOrAdmin(
        User $user,
        Inspection $inspection
    ): bool {
        return $this->isAdmin($user)
            || (int) $inspection->inspected_by === (int) $user->id;
    }

    // Determine whether the user can view any inspections.
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Determine whether the user can view the inspection.
     
    public function view(User $user, Inspection $inspection): bool
    {
        return true;
    }

    // Determine whether the user can create inspections.
    public function create(User $user): bool
    {
        return true;
    }

    // Determine whether the user can update the inspection.
    // Only the inspector or an administrator can update
    // Draft or Returned inspections.
    public function update(User $user, Inspection $inspection): bool
    {
        return $inspection->status->isEditable()
            && $this->isInspectorOrAdmin($user, $inspection);
    }

    // Determine whether the user can submit the inspection.
    // Only the inspector or an administrator can submit
    // Draft or Returned inspections.
    public function submit(User $user, Inspection $inspection): bool
    {
        return $inspection->status->isEditable()
            && $this->isInspectorOrAdmin($user, $inspection);
    }

    // Determine whether the user can review the inspection.
    // Only administrators can review Submitted inspections.
    public function review(User $user, Inspection $inspection): bool
    {
        return $this->isAdmin($user)
            && $inspection->status === InspectionStatus::Submitted;
    }

    // Determine whether the user can delete the inspection.
    // Only administrators can delete Draft or Returned inspections.
    public function delete(User $user, Inspection $inspection): bool
    {
        return $this->isAdmin($user)
            && $inspection->status->isEditable();
    }
}
