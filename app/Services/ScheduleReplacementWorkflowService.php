<?php

namespace App\Services;

use App\Models\ScheduleReplacement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleReplacementWorkflowService
{
    /*
    | Submit
    */

    public function submit(
        ScheduleReplacement $replacement,
        User $user
    ): ScheduleReplacement {
        return DB::transaction(function () use ($replacement, $user) {

            $record = ScheduleReplacement::query()
                ->lockForUpdate()
                ->findOrFail($replacement->id);

            if (
                (int) $record->performed_by !== (int) $user->id
                && !$this->isAdmin($user)
            ) {
                throw new AuthorizationException(
                    'You are not allowed to submit this Schedule Replacement.'
                );
            }

            if (!$record->isEditable()) {
                throw ValidationException::withMessages([
                    'status' => 'Only Draft or Returned records can be submitted.',
                ]);
            }

            if (!$record->results()->exists()) {
                throw ValidationException::withMessages([
                    'results' => 'A Schedule Replacement must contain checklist results before submission.',
                ]);
            }

            $record->update([
                'status' => ScheduleReplacement::STATUS_SUBMITTED,
                'submitted_at' => now(),

                // Reset previous review information.
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performedBy',
                'reviewedBy',
                'results.parts',
            ]);
        });
    }

    /*
    | Review
    */

    public function review(
        ScheduleReplacement $replacement,
        User $reviewer,
        string $decision,
        ?string $notes = null
    ): ScheduleReplacement {
        return DB::transaction(function () use (
            $replacement,
            $reviewer,
            $decision,
            $notes
        ) {

            $record = ScheduleReplacement::query()
                ->lockForUpdate()
                ->findOrFail($replacement->id);

            if (!$this->isAdmin($reviewer)) {
                throw new AuthorizationException(
                    'Only administrators can review Schedule Replacements.'
                );
            }

            if ($record->status !== ScheduleReplacement::STATUS_SUBMITTED) {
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
                    ? ScheduleReplacement::STATUS_APPROVED
                    : ScheduleReplacement::STATUS_RETURNED,

                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => filled($notes)
                    ? trim($notes)
                    : null,
            ]);

            return $record->fresh([
                'vehicle',
                'crane',
                'performedBy',
                'reviewedBy',
                'results.parts',
            ]);
        });
    }

    /*
    | Authorization Helper
    */

    private function isAdmin(User $user): bool
    {
        return $user->role?->value === 'admin';
    }
}
