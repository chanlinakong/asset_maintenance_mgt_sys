<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceSchedule;
use App\Notifications\MaintenanceDueNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;



class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        /*
         * Get active schedules that:
         * - Have started an alert cycle.
         * - Are not currently being maintained.
         */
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

        /*
         * Keep only schedules that currently need attention.
         */
        $schedules = $schedules
            ->filter(function (MaintenanceSchedule $schedule) {
                $currentKilometers =
                    $schedule->vehicle?->current_kilometers;

                return in_array(
                    $schedule->dueStatus($currentKilometers),
                    ['overdue', 'due_soon'],
                    true
                );
            })
            ->values();

        /*
         * Retrieve notification records for these schedules.
         * These records remain in the database as historical records.
         */
        $scheduleIds = $schedules->pluck('id');

        $notificationGroups = $user->notifications()
            ->where('type', MaintenanceDueNotification::class)
            ->whereIn('data->schedule_id', $scheduleIds)
            ->latest()
            ->get()
            ->groupBy(function ($notification) {
                return (string) ($notification->data['schedule_id'] ?? '');
            });

        /*
         * Build one display item per schedule.
         *
         * If any notification for the schedule is unread,
         * use the latest unread notification.
         * Otherwise, use its latest notification.
         */
        $items = $schedules
            ->map(function (MaintenanceSchedule $schedule) use ($notificationGroups) {

                $records = $notificationGroups->get(
                    (string) $schedule->id,
                    collect()
                );

                if ($records->isEmpty()) {
                    return null;
                }

                $notification = $records->first(
                    fn($item) => $item->read_at === null
                ) ?? $records->first();

                $currentKilometers =
                    $schedule->vehicle?->current_kilometers;

                return (object) [
                    'schedule' => $schedule,
                    'notification' => $notification,
                    'current_status' => $schedule->dueStatus(
                        $currentKilometers
                    ),
                    'has_unread' => $records->contains(
                        fn($item) => $item->read_at === null
                    ),
                ];
            })
            ->filter()
            ->sortBy(function ($item) {
                // Show overdue schedules before due-soon schedules.
                return $item->current_status === 'overdue' ? 0 : 1;
            })
            ->values();

        /*
         * Paginate the schedule-based collection.
         */
        $perPage = 7;

        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $notifications = new LengthAwarePaginator(
            $items->forPage($currentPage, $perPage)->values(),
            $items->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $unreadCount = $items
            ->where('has_unread', true)
            ->count();

        return view(
            'notifications.index',
            compact('notifications', 'unreadCount')
        );
    }

    public function read(
        Request $request,
        string $notification
    ): RedirectResponse {

        $item = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        $scheduleId = $item->data['schedule_id'] ?? null;

        if ($scheduleId) {

            /*
             * One index row represents one schedule.
             * Mark all its notifications as read.
             */
            $request->user()
                ->notifications()
                ->where('type', MaintenanceDueNotification::class)
                ->where('data->schedule_id', $scheduleId)
                ->whereNull('read_at')
                ->update([
                    'read_at' => now(),
                ]);

            return redirect()->route(
                'maintenance-schedules.show',
                $scheduleId
            );
        }

        $item->markAsRead();

        return redirect()->route('notifications.index');
    }

    public function readAll(
        Request $request
    ): RedirectResponse {

        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return back()->with(
            'success',
            'All notifications marked as read.'
        );
    }

    public function unread(
        Request $request,
        string $notification
    ): RedirectResponse {

        $item = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        $item->markAsUnread();

        return back()->with(
            'success',
            'Notification marked as unread.'
        );
    }
}
