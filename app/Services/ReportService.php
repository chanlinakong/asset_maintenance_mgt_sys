<?php

namespace App\Services;

use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    public function generate(array $filters): array
    {
        $recordReportTypes = [
            'maintenance_work_photos',
            'spare_parts_repair',
        ];

        // These two reports belong to exactly one maintenance record.
        if (in_array($filters['report_type'], $recordReportTypes, true)) {
            $record = MaintenanceRecord::query()
                ->with([
                    'vehicle',
                    'recordDefects.assetDefect.defectType',
                    'maintenanceParts.part',
                    'visits.technician',
                    'visits.repairWorks.maintenanceRecordDefect.assetDefect.defectType',
                    'visits.repairWorks.maintenanceParts.part',
                    'visits.attachments',
                    'attachments',
                ])
                ->withSum(
                    'maintenanceParts as calculated_parts_cost',
                    'total_cost'
                )
                ->findOrFail($filters['maintenance_record_id']);

            $report = match ($filters['report_type']) {
                'maintenance_work_photos' =>
                    $this->maintenanceWorkPhotoReport($record),

                'spare_parts_repair' =>
                    $this->sparePartsRepairReport($record),
            };

            return [
                ...$report,

                'period_label' => $record->reported_at?->format('d M Y')
                    ?? 'Not specified',

                'generated_at' => now()->format('d M Y H:i A'),
                'generated_by' => auth()->user()?->name ?? 'System',

                'maintenance_record' => $record,
                'vehicle' => $record->vehicle,
                'report_number' => $this->reportNumber($record),
                'cost_summary' => $this->costSummary($record),

                // Fixed report configuration
                'organization' => config('reports.organization'),
                'customer' => config('reports.customer'),
                'signatures' => config('reports.signatures'),
            ];
        }

        // Original five reports retain their existing date filtering.
        [$from, $to] = $this->resolveDates($filters);

        $report = match ($filters['report_type']) {
            'vehicle_status' => $this->vehicleStatusReport($filters),
            'maintenance_history' => $this->maintenanceHistoryReport($filters, $from, $to),
            'monthly_maintenance' => $this->monthlyMaintenanceReport($filters, $from, $to),
            'maintenance_schedule' => $this->maintenanceScheduleReport($filters, $from, $to),
            'maintenance_cost' => $this->maintenanceCostReport($filters, $from, $to),
        };

        return [
            ...$report,
            'period_label' => $this->periodLabel($filters, $from, $to),
            'vehicle_status_label' => $this->vehicleStatusLabel(
                $filters['vehicle_status'] ?? ''
            ),
            'generated_at' => now()->format('d M Y H:i A'),
            'generated_by' => auth()->user()?->name ?? 'System',
        ];
    }

    /**
     * Resolve the selected reporting period.
     *
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function resolveDates(array $filters): array
    {
        $period = $filters['period'] ?? 'all';
        $now = now();

        return match ($period) {
            'today' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
            ],

            'yesterday' => [
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
            ],

            'this_month' => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ],

            'last_month' => [
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ],

            'last_3_months' => [
                $now->copy()->subMonths(2)->startOfMonth(),
                $now->copy()->endOfMonth(),
            ],

            'this_year' => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear(),
            ],

            'last_year' => [
                $now->copy()->subYear()->startOfYear(),
                $now->copy()->subYear()->endOfYear(),
            ],

            'custom' => [
                Carbon::parse($filters['from'])->startOfDay(),
                Carbon::parse($filters['to'])->endOfDay(),
            ],

            default => [null, null],
        };
    }

    private function applyDateRange(
        Builder $query,
        string $column,
        ?Carbon $from,
        ?Carbon $to
    ): Builder {
        return $query
            ->when(
                $from !== null,
                fn(Builder $q) => $q->where($column, '>=', $from)
            )
            ->when(
                $to !== null,
                fn(Builder $q) => $q->where($column, '<=', $to)
            );
    }

    private function applyVehicleStatus(
        Builder $query,
        string $relation,
        string $status
    ): Builder {
        if ($status === '') {
            return $query;
        }

        return $query->whereHas(
            $relation,
            fn(Builder $vehicleQuery) => $vehicleQuery->where(
                'status',
                $status
            )
        );
    }

    private function maintenanceQuery(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): Builder {
        $query = MaintenanceRecord::query()
            ->with('vehicle')
            ->withSum(
                'maintenanceParts as calculated_parts_cost',
                'total_cost'
            )
            ->when(
                $filters['maintenance_status'] ?? '',
                fn(Builder $q, string $status) => $q->where(
                    'status',
                    $status
                )
            )
            ->when(
                $filters['maintenance_type'] ?? '',
                fn(Builder $q, string $type) => $q->where(
                    'type',
                    $type
                )
            );

        $this->applyDateRange($query, 'reported_at', $from, $to);

        return $this->applyVehicleStatus(
            $query,
            'vehicle',
            $filters['vehicle_status'] ?? ''
        );
    }

    /**
     * Get the calculated spare-parts cost.
     * Source of truth: maintenance_parts.total_cost
     */
    private function partsCost(MaintenanceRecord $record): float
    {
        return (float) ($record->calculated_parts_cost ?? 0);
    }

    /**
     * Get labor cost.
     */
    private function laborCost(MaintenanceRecord $record): float
    {
        return (float) ($record->labor_cost ?? 0);
    }

    /**
     * Get other expenses.
     */
    private function otherCost(MaintenanceRecord $record): float
    {
        return (float) ($record->other_cost ?? 0);
    }

    /**
     * Calculate the actual total maintenance cost.
     */
    private function totalCost(MaintenanceRecord $record): float
    {
        return $this->partsCost($record)
            + $this->laborCost($record)
            + $this->otherCost($record);
    }

    /**
     * Return a complete cost summary for a maintenance record.
     */
    private function costSummary(MaintenanceRecord $record): array
    {
        return [
            'parts_cost' => $this->partsCost($record),
            'labor_cost' => $this->laborCost($record),
            'other_cost' => $this->otherCost($record),
            'total_cost' => $this->totalCost($record),
        ];
    }

    private function vehicleStatusReport(array $filters): array
    {
        $vehicles = Vehicle::query()
            ->withCount(['maintenanceRecords', 'maintenanceSchedules'])
            ->when(
                $filters['vehicle_status'] ?? '',
                fn(Builder $q, string $status) => $q->where(
                    'status',
                    $status
                )
            )
            ->orderBy('vehicle_code')
            ->get();

        $rows = $vehicles->map(
            fn(Vehicle $vehicle) => [
                $vehicle->vehicle_code,
                $vehicle->name,
                $vehicle->type,
                $vehicle->brand,
                $vehicle->model,
                $vehicle->registration_number,
                $this->formatLabel($vehicle->status),
                $vehicle->current_kilometers,
                $vehicle->purchase_date?->format('Y-m-d'),
                $vehicle->maintenance_records_count,
                $vehicle->maintenance_schedules_count,
            ]
        )->all();

        // Append total vehicle count.
        $rows[] = [
            'TOTAL VEHICLES: ' . $vehicles->count(),
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ];

        return [
            'title' => 'Vehicle Status Report',
            'headers' => [
                'Vehicle Code',
                'Vehicle Name',
                'Vehicle Type',
                'Brand',
                'Model',
                'Registration Number',
                'Vehicle Status',
                'Current Kilometers',
                'Purchase Date',
                'Maintenance Records',
                'Maintenance Schedules',
            ],
            'rows' => $rows,
        ];
    }

    private function formatLabel(mixed $value): string
    {
        $value = $this->enumValue($value);

        return str($value)
            ->replace('_', ' ')
            ->replace('-', ' ')
            ->squish()
            ->title()
            ->toString();
    }

    private function maintenanceHistoryReport(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): array {
        $records = $this->maintenanceQuery($filters, $from, $to)
            ->latest('reported_at')
            ->get();

        $rows = $records->map(
            fn(MaintenanceRecord $record) => [
                $record->reported_at?->format('Y-m-d'),
                $record->vehicle?->vehicle_code,
                $record->vehicle?->name,
                $record->title,
                $this->formatLabel($record->type),
                $this->formatLabel($record->status),

                $this->partsCost($record),
                $this->laborCost($record),
                $this->otherCost($record),
                $this->totalCost($record),
            ]
        )->all();

        // Calculate totals using the same cost calculation.
        $totalPartsCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->partsCost($record)
        );

        $totalLaborCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->laborCost($record)
        );

        $totalOtherCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->otherCost($record)
        );

        $totalReportedCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->totalCost($record)
        );

        // Add the total row below the records.
        $rows[] = [
            '',                 // Reported Date
            '',                 // Vehicle Code
            '',                 // Vehicle Name
            '',                 // Maintenance Title
            '',                 // Maintenance Type
            'TOTAL',            // Maintenance Status
            (float) $totalPartsCost,
            (float) $totalLaborCost,
            (float) $totalOtherCost,
            (float) $totalReportedCost,
        ];

        return [
            'report_type' => 'maintenance_history',
            'title' => 'Maintenance History Report',
            'headers' => [
                'Reported Date',
                'Vehicle Code',
                'Vehicle Name',
                'Maintenance Title',
                'Maintenance Type',
                'Maintenance Status',
                'Parts Cost',
                'Labor Cost',
                'Other Cost',
                'Reported Cost',
            ],
            'rows' => $rows,
        ];
    }
    private function monthlyMaintenanceReport(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): array {
        $records = $this->maintenanceQuery($filters, $from, $to)
            ->whereNotNull('reported_at')
            ->orderBy('reported_at')
            ->get();

        $groups = $records->groupBy(
            fn(MaintenanceRecord $record) => $record->reported_at->format('Y-m')
        );

        $rows = $groups->map(
            function (Collection $monthRecords, string $month): array {
                return [
                    Carbon::createFromFormat('!Y-m', $month)->format('F Y'),
                    $monthRecords->count(),
                    $monthRecords->filter(
                        fn(MaintenanceRecord $record) =>
                            $this->enumValue($record->status)
                            === MaintenanceStatus::Completed->value
                    )->count(),
                    $monthRecords->filter(
                        fn(MaintenanceRecord $record) =>
                            $this->enumValue($record->status)
                            === MaintenanceStatus::InProgress->value
                    )->count(),
                    $monthRecords->filter(
                        fn(MaintenanceRecord $record) =>
                            $this->enumValue($record->status)
                            === MaintenanceStatus::Pending->value
                    )->count(),
                    $monthRecords->sum(
                        fn(MaintenanceRecord $record) => $this->totalCost($record)
                    ),
                ];
            }
        )->values()->all();

        // Calculate grand totals across all months.
        $totalRecords = $records->count();

        $totalCompleted = $records->filter(
            fn(MaintenanceRecord $record) =>
                $this->enumValue($record->status)
                === MaintenanceStatus::Completed->value
        )->count();

        $totalInProgress = $records->filter(
            fn(MaintenanceRecord $record) =>
                $this->enumValue($record->status)
                === MaintenanceStatus::InProgress->value
        )->count();

        $totalPending = $records->filter(
            fn(MaintenanceRecord $record) =>
                $this->enumValue($record->status)
                === MaintenanceStatus::Pending->value
        )->count();

        $totalCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->totalCost($record)
        );

        // Append the TOTAL row.
        $rows[] = [
            'TOTAL',
            $totalRecords,
            $totalCompleted,
            $totalInProgress,
            $totalPending,
            $totalCost,
        ];

        return [
            'title' => 'Monthly Maintenance Report',
            'headers' => [
                'Month',
                'Maintenance Records',
                'Completed',
                'In Progress',
                'Pending',
                'Total Cost',
            ],
            'rows' => $rows,
        ];
    }

    private function maintenanceScheduleReport(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): array {
        $query = MaintenanceSchedule::query()
            ->with('vehicle')
            ->when(
                $filters['vehicle_status'] ?? '',
                fn(Builder $q, string $status) => $q->whereHas(
                    'vehicle',
                    fn(Builder $v) => $v->where('status', $status)
                )
            );

        $this->applyDateRange($query, 'next_due_date', $from, $to);

        $schedules = $query
            ->orderBy('next_due_date')
            ->get();

        return [
            'title' => 'Maintenance Schedule Report',
            'headers' => [
                'Vehicle Code',
                'Vehicle Name',
                'Schedule Title',
                'Active',
                'Due Status',
                'Last Service Date',
                'Next Due Date',
                'Last Service Kilometers',
                'Next Due Kilometers',
                'Current Kilometers',
                'Interval Days',
                'Interval Kilometers',
            ],
            'rows' => $schedules->map(
                function (MaintenanceSchedule $schedule): array {
                    $vehicle = $schedule->vehicle;
                    $currentKm = $vehicle?->current_kilometers;

                    return [
                        $vehicle?->vehicle_code,
                        $vehicle?->name,
                        $schedule->title,
                        $schedule->is_active ? 'Yes' : 'No',
                        str($schedule->dueStatus($currentKm))
                            ->replace('_', ' ')
                            ->title()
                            ->toString(),
                        $schedule->last_service_date?->format('Y-m-d'),
                        $schedule->next_due_date?->format('Y-m-d'),
                        $schedule->last_service_kilometers,
                        $schedule->next_due_kilometers,
                        $currentKm,
                        $schedule->interval_days,
                        $schedule->interval_kilometers,
                    ];
                }
            )->all(),
        ];
    }
    private function maintenanceCostReport(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): array {
        $records = $this->maintenanceQuery($filters, $from, $to)->get();

        $groups = $records->groupBy(
            fn(MaintenanceRecord $record) => $record->vehicle_id
        );

        $rows = $groups->map(
            function (Collection $vehicleRecords): array {
                $vehicle = $vehicleRecords->first()?->vehicle;

                $totalCost = $vehicleRecords->sum(
                    fn(MaintenanceRecord $record) => $this->totalCost($record)
                );

                $recordCount = $vehicleRecords->count();

                return [
                    $vehicle?->vehicle_code,
                    $vehicle?->name,
                    $vehicle?->type,
                    $recordCount,
                    $totalCost,
                    $recordCount > 0 ? $totalCost / $recordCount : 0,
                ];
            }
        )->sortByDesc(
                fn(array $row) => $row[4]
            )->values()->all();

        // Calculate grand totals across all vehicles.
        $totalRecords = $records->count();
        $grandTotalCost = $records->sum(
            fn(MaintenanceRecord $record) => $this->totalCost($record)
        );

        // Append the TOTAL row.
        $rows[] = [
            '',
            '',
            'TOTAL',
            $totalRecords,
            $grandTotalCost,
            $totalRecords > 0 ? $grandTotalCost / $totalRecords : 0,
        ];

        return [
            'title' => 'Maintenance Cost Report',
            'headers' => [
                'Vehicle Code',
                'Vehicle Name',
                'Vehicle Type',
                'Maintenance Records',
                'Total Cost',
                'Average Cost per Record',
            ],
            'rows' => $rows,
        ];
    }

    private function enumValue(mixed $value): string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return $value->name;
        }

        if (is_object($value) && property_exists($value, 'value')) {
            return (string) $value->value;
        }

        return (string) ($value ?? '');
    }
    private function periodLabel(
        array $filters,
        ?Carbon $from,
        ?Carbon $to
    ): string {
        $period = $filters['period'] ?? 'all';

        // Custom date range.
        if ($period === 'custom') {
            if ($from === null || $to === null) {
                return 'Custom Period';
            }

            return $from->format('d M Y') . ' - ' . $to->format('d M Y');
        }

        // All dates: show the actual range of the report data.
        if ($period === 'all') {
            return ($from?->format('d M Y') ?? 'Beginning')
                . ' - '
                . ($to?->format('d M Y') ?? now()->format('d M Y'));
        }

        // Use the resolved dates instead of descriptive labels.
        if ($from !== null && $to !== null) {
            if ($from->isSameDay($to)) {
                return $from->format('d M Y');
            }

            return $from->format('d M Y') . ' - ' . $to->format('d M Y');
        }

        return match ($period) {
            'today' => now()->format('d M Y'),
            'yesterday' => now()->subDay()->format('d M Y'),
            'this_month' => now()->startOfMonth()->format('d M Y')
                . ' - ' . now()->format('d M Y'),
            'last_month' => now()->subMonthNoOverflow()->startOfMonth()->format('d M Y')
                . ' - ' . now()->subMonthNoOverflow()->endOfMonth()->format('d M Y'),
            'last_3_months' => now()->subMonths(2)->startOfMonth()->format('d M Y')
                . ' - ' . now()->format('d M Y'),
            'this_year' => now()->startOfYear()->format('d M Y')
                . ' - ' . now()->endOfYear()->format('d M Y'),
            'last_year' => now()->subYear()->startOfYear()->format('d M Y')
                . ' - ' . now()->subYear()->endOfYear()->format('d M Y'),
            default => 'All Dates',
        };
    }


    private function vehicleStatusLabel(string $status): string
    {
        if ($status === '') {
            return 'All Vehicle Statuses';
        }

        return str($status)->replace('_', ' ')->title()->toString();
    }

    private function reportNumber(MaintenanceRecord $record): string
    {
        $year = $record->reported_at?->format('y')
            ?? $record->created_at?->format('y')
            ?? now()->format('y');

        return 'TR' . $year . '-' . str_pad(
            (string) $record->id,
            3,
            '0',
            STR_PAD_LEFT
        );
    }


    private function maintenanceWorkPhotoReport(
        MaintenanceRecord $record
    ): array {
        $workRows = [];
        $photoRows = [];

        /* 1. Collect maintenance visit data and photo evidence */

        foreach ($record->visits as $visit) {

            $stagePhotos = [
                'before' => [],
                'during' => [],
                'after' => [],
            ];

            // Collect photos belonging to this visit.
            foreach ($visit->attachments as $attachment) {

                $stage = strtolower(
                    (string) $attachment->attachment_type
                );

                if (!array_key_exists($stage, $stagePhotos)) {
                    continue;
                }

                // Only include image attachments.
                $mime = strtolower(
                    (string) $attachment->file_type
                );

                if (!str_starts_with($mime, 'image/')) {
                    continue;
                }

                // Skip missing files.
                if (
                    !Storage::disk('public')->exists(
                        $attachment->file_path
                    )
                ) {
                    continue;
                }

                $stagePhotos[$stage][] = [
                    'file_name' => $attachment->file_name,

                    'url' => Storage::disk('public')->url(
                        $attachment->file_path
                    ),

                    'path' => Storage::disk('public')->path(
                        $attachment->file_path
                    ),
                ];
            }

            /* 2. Collect repair work activities */

            foreach ($visit->repairWorks as $work) {

                $defect = $work->maintenanceRecordDefect?->assetDefect;

                $workRows[] = [
                    'visit_number' => $visit->visit_number,

                    'date' => $visit->started_at?->format('d-m-Y'),

                    'technician' => $visit->technician?->name ?? 'N/A',

                    'defect' => $defect?->title ?? 'N/A',

                    'work_description' => $work->work_description,

                    // Repair work has one remarks field.
                    'remarks' => $work->remarks,
                ];
            }

            /* 3. Store one photo evidence group per visit */

            $photoRows[] = [
                'visit_number' => $visit->visit_number,

                'technician' => $visit->technician?->name ?? 'N/A',

                'date' => $visit->started_at?->format('d-m-Y'),

                'before' => $stagePhotos['before'],

                'during' => $stagePhotos['during'],

                'after' => $stagePhotos['after'],
            ];
        }

        /* 4. Collect general maintenance record attachments */

        $generalPhotos = [
            'before' => [],
            'during' => [],
            'after' => [],
        ];

        foreach ($record->attachments as $attachment) {

            $stage = strtolower(
                (string) $attachment->attachment_type
            );

            if (!array_key_exists($stage, $generalPhotos)) {
                continue;
            }

            // Only include images.
            $mime = strtolower(
                (string) $attachment->file_type
            );

            if (!str_starts_with($mime, 'image/')) {
                continue;
            }

            // Skip missing files.
            if (
                !Storage::disk('public')->exists(
                    $attachment->file_path
                )
            ) {
                continue;
            }

            $generalPhotos[$stage][] = [
                'file_name' => $attachment->file_name,

                'url' => Storage::disk('public')->url(
                    $attachment->file_path
                ),

                'path' => Storage::disk('public')->path(
                    $attachment->file_path
                ),
            ];
        }

        /* 5. Return report data */

        return [
            'report_type' => 'maintenance_work_photos',

            'title' => 'របាយការណ៍ការងារថែទាំ និងរូបថតជាភស្តុតាង',

            'subtitle' => 'Maintenance Work and Photo Evidence',

            'work_rows' => $workRows,

            'photo_rows' => $photoRows,

            'general_photos' => $generalPhotos,

            'vehicle' => $record->vehicle,

            'maintenance_record' => $record,
        ];
    }

    private function sparePartsRepairReport(
        MaintenanceRecord $record
    ): array {
        $rows = [];

        foreach ($record->visits->sortBy('visit_number') as $visit) {
            foreach ($visit->repairWorks as $work) {
                $defect = $work->maintenanceRecordDefect?->assetDefect;

                $parts = $work->maintenanceParts;

                // Preserve repair work even if no spare part was used.
                if ($parts->isEmpty()) {
                    $rows[] = [
                        'defect_title' => $defect?->title ?? '',
                        'work_description' => $work->work_description ?? '',
                        'part_name' => '',
                        'quantity' => null,
                        'part_resource' => '',
                        'note' => '',
                    ];

                    continue;
                }

                // Create one report row for each spare part used.
                foreach ($parts as $part) {
                    $rows[] = [
                        'defect_title' => $defect?->title ?? '',

                        'work_description' => $work->work_description ?? '',

                        'part_name' => $part->part_name
                            ?: $part->part?->name
                            ?: '',

                        'quantity' => $part->quantity,

                        // Reserved for future report fields.
                        'part_resource' => '',
                        'note' => '',
                    ];
                }
            }
        }

        return [
            'report_type' => 'spare_parts_repair',

            'title' => 'របាយការណ៍គ្រឿងបន្លាស់ និងការងារជួសជុល',

            'subtitle' => 'Spare Parts and Repair Work Report',

            'vehicle' => $record->vehicle,

            'maintenance_record' => $record,

            'report_number' => $this->reportNumber($record),

            'start_date' => $record->started_at,

            'end_date' => $record->completed_at,

            'rows' => $rows,

            'total_rows' => count($rows),
        ];
    }
}