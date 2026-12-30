<?php

namespace App\Policies;

use App\Models\InventoryTransaction;
use App\Models\User;

class InventoryTransactionPolicy
{
    private function isAdmin(User $user): bool
    {
        return $user->role?->value === 'admin';
    }

    private function isStaff(User $user): bool
    {
        return $user->role?->value === 'staff';
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $this->isStaff($user);
    }

    public function view(
        User $user,
        InventoryTransaction $transaction
    ): bool {
        return $this->isAdmin($user) || $this->isStaff($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $this->isStaff($user);
    }

    public function update(
        User $user,
        InventoryTransaction $transaction
    ): bool {
        if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
            return false;
        }

        return $this->isAdmin($user)
            || (
                $this->isStaff($user)
                && $transaction->created_by === $user->id
            );
    }

    public function post(
        User $user,
        InventoryTransaction $transaction
    ): bool {
        if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        if (!$this->isStaff($user)) {
            return false;
        }

        // Staff can post routine stock movements only.
        return in_array($transaction->transaction_type, [
            InventoryTransaction::TYPE_RECEIPT,
            InventoryTransaction::TYPE_ISSUE,
            InventoryTransaction::TYPE_RETURN,
        ], true);
    }

    public function cancel(
        User $user,
        InventoryTransaction $transaction
    ): bool {
        if ($transaction->status !== InventoryTransaction::STATUS_DRAFT) {
            return false;
        }

        return $this->isAdmin($user)
            || (
                $this->isStaff($user)
                && $transaction->created_by === $user->id
            );
    }

    public function reverse(
        User $user,
        InventoryTransaction $transaction
    ): bool {
        return $this->isAdmin($user)
            && $transaction->status === InventoryTransaction::STATUS_POSTED
            && $transaction->reversal_of_id === null
            && !$transaction->reversedBy()->exists();
    }
}
