<?php

namespace App\Notifications;

use App\Models\MaintenanceSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaintenanceDueNotification extends Notification
{
    use Queueable;

    public function __construct(
        public MaintenanceSchedule $schedule,
        public string $reason = 'overdue',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $vehicle = $this->schedule->vehicle;

        $currentKilometers = $vehicle?->current_kilometers;

        $dueReason = $this->schedule->alertDueReason(
            $currentKilometers
        );

        return [
            'schedule_id' => $this->schedule->id,

            'vehicle_id' => $this->schedule->vehicle_id,

            'vehicle_code' => $vehicle?->vehicle_code,

            'vehicle_name' => $vehicle?->name,

            'title' => $this->schedule->title,

            'reason' => $this->reason,

            'due_reason' => $dueReason,

            'message' => $this->buildMessage(
                $vehicle?->vehicle_code,
                $dueReason
            ),
        ];
    }

    private function buildMessage(
        ?string $vehicleCode,
        string $dueReason
    ): string {
        $vehicle = $vehicleCode ?? 'Unknown vehicle';

        $statusMessage = match ($this->reason) {
            'overdue' => 'is overdue',
            'due_soon' => 'is due soon',
            default => 'requires attention',
        };

        $dueDescription = match ($dueReason) {
            'date' => 'by date',
            'kilometers' => 'by mileage',
            'both' => 'by date and mileage',
            default => null,
        };

        $message = "{$vehicle} - "
            . "{$this->schedule->title} {$statusMessage}";

        if ($dueDescription) {
            $message .= " ({$dueDescription})";
        }

        return $message . '.';
    }
}
