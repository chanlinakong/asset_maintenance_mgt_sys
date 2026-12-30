<?php

namespace App\Services;

use App\Models\AfterInspection;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AfterInspectionWorkflowService
{
    /**
     * Submit a Draft or Returned After Inspection for review.
     */
    public function submit(
        AfterInspection $afterInspection,
        User $user
    ): AfterInspection {
        return DB::transaction(function () use ($afterInspection, $user) {

            $record = AfterInspection::query()
                ->lockForUpdate()
                ->findOrFail($afterInspection->id);

            // Only the performer or an administrator may submit.
            if (
                $record->performed_by !== $user->id
                && !$this->isAdmin($user)
            ) {
                throw new AuthorizationException(
                    'You are not allowed to submit this After Inspection.'
                );
            }

            if (!$record->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Only Draft or Returned records can be submitted.',
                ]);
            }

            $record->update([
                'status' => AfterInspection::STATUS_SUBMITTED,
                'submitted_at' => now(),

                // Clear the previous review result when resubmitting.
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performer',
                'reviewer',
                'results.parts',
            ]);
        });
    }

    /**
     * Approve or return a Submitted After Inspection.
     */
    public function review(
        AfterInspection $afterInspection,
        User $reviewer,
        string $decision,
        ?string $notes = null
    ): AfterInspection {
        return DB::transaction(function () use (
            $afterInspection,
            $reviewer,
            $decision,
            $notes
        ) {
            $record = AfterInspection::query()
                ->lockForUpdate()
                ->findOrFail($afterInspection->id);

            if (!$this->isAdmin($reviewer)) {
                throw new AuthorizationException(
                    'Only administrators can review After Inspections.'
                );
            }

            if ($record->status !== AfterInspection::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Only Submitted records can be reviewed.',
                ]);
            }

            if (!in_array($decision, ['approve', 'return'], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Invalid review decision.',
                ]);
            }

            if ($decision === 'return' && blank($notes)) {
                throw ValidationException::withMessages([
                    'review_notes' => 'A reason is required when returning a record.',
                ]);
            }

            $record->update([
                'status' => $decision === 'approve'
                    ? AfterInspection::STATUS_APPROVED
                    : AfterInspection::STATUS_RETURNED,

                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => filled($notes) ? trim($notes) : null,
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performer',
                'reviewer',
                'results.parts',
            ]);
        });
    }

    private function isAdmin(User $user): bool
    {
        return $user->role?->value === 'admin';
    }
}