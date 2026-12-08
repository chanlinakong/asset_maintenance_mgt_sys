<?php

namespace App\Console\Commands;

use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Notifications\MaintenanceDueNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckMaintenanceSchedules extends Command
{
    protected $signature = 'maintenance:check-schedules';

    protected $description =
        'Check maintenance schedules and notify users about due maintenance';

    private const OVERDUE_REMINDER_DAYS = 3;

    public function handle(): int
    {
        // Get schedule IDs first. Each schedule is processed
        // separately inside its own transaction.
        $scheduleIds = MaintenanceSchedule::query()
            ->pluck('id');

        $users = User::query()
            ->whereIn('role', ['admin', 'staff'])
            ->where('is_active', true)
            ->get();

        $notified = 0;

        foreach ($scheduleIds as $scheduleId) {

            $eventGenerated = DB::transaction(function () use (
                $scheduleId,
                $users
            ): bool {

                // Lock the schedule to prevent concurrent
                // command executions from sending duplicates.
                $schedule = MaintenanceSchedule::query()
                    ->with('vehicle')
                    ->whereKey($scheduleId)
                    ->lockForUpdate()
                    ->first();

                if (!$schedule) {
                    return false;
                }

                // Ignore inactive schedules and reset their
                // notification cycle.
                if (!$schedule->is_active) {
                    $schedule->resetAlertTracking();

                    return false;
                }

                // Do not notify while maintenance is active.
                if ($schedule->activeMaintenance()) {
                    $schedule->resetAlertTracking();

                    return false;
                }

                // Always calculate using the latest vehicle mileage.
                $currentKilometers =
                    $schedule->vehicle?->current_kilometers;

                $status = $schedule->dueStatus(
                    $currentKilometers
                );

                // Clear tracking when the schedule is up to date.
                if ($status === 'up_to_date') {
                    $schedule->resetAlertTracking();

                    return false;
                }

                // Do not update tracking if there are no
                // eligible users to receive notifications.
                if ($users->isEmpty()) {
                    return false;
                }

                $shouldNotify = false;

                // First notification or status transition.
                if ($schedule->last_alert_status !== $status) {
                    $shouldNotify = true;
                }

                // Remind every 3 elapsed days while overdue.
                elseif (
                    $status === 'overdue'
                    && (
                        !$schedule->last_alerted_at
                        || $schedule->last_alerted_at->lte(
                            now()->subDays(
                                self::OVERDUE_REMINDER_DAYS
                            )
                        )
                    )
                ) {
                    $shouldNotify = true;
                }

                if (!$shouldNotify) {
                    return false;
                }

                // Create database notifications for eligible users.
                foreach ($users as $user) {
                    $user->notify(
                        new MaintenanceDueNotification(
                            $schedule,
                            $status
                        )
                    );
                }

                // Update tracking only after notification creation.
                $schedule->forceFill([
                    'last_alert_status' => $status,
                    'last_alerted_at' => now(),
                ])->save();

                return true;
            });

            if ($eventGenerated) {
                $notified++;
            }
        }

        $this->info(
            "Checked {$scheduleIds->count()} schedules. "
            . "{$notified} notification events generated."
        );

        return self::SUCCESS;
    }
}
