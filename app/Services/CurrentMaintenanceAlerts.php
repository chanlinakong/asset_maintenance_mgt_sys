<?php

namespace App\Services;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Notifications\MaintenanceDueNotification;

class CurrentMaintenanceAlerts
{
    /**
     * Count unread current maintenance alerts.
     *
     * Each schedule is counted only once, even if it has
     * multiple unread notification records.
     */
    public function unreadCount(User $user): int
    {
        $schedules = MaintenanceSchedule::query()
            ->with('vehicle')
            ->where('is_active', true)
            ->whereNotNull('last_alert_status')
            ->whereDoesntHave('maintenanceRecords', function ($query) {
                $query->whereIn('status', [
                    MaintenanceStatus::Pending->value,
                    MaintenanceStatus::InProgress->value,
                ]);
            })
            ->get();

        // Keep only schedules that currently need attention.
        $currentScheduleIds = $schedules
            ->filter(function (MaintenanceSchedule $schedule) {
                $currentKilometers =
                    $schedule->vehicle?->current_kilometers;

                return in_array(
                    $schedule->dueStatus($currentKilometers),
                    ['overdue', 'due_soon'],
                    true
                );
            })
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        if (empty($currentScheduleIds)) {
            return 0;
        }

        // Retrieve unread maintenance notification events.
        $unreadNotifications = $user->unreadNotifications()
            ->where('type', MaintenanceDueNotification::class)
            ->get(['data']);

        // Count distinct schedules, not individual notifications.
        return $unreadNotifications
            ->pluck('data.schedule_id')
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->intersect($currentScheduleIds)
            ->count();
    }
}
