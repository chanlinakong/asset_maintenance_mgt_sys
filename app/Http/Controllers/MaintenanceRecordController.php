<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\MaintenanceRecord;
use App\Models\Vehicle;
use App\Http\Requests\StoreMaintenanceRecordRequest;
use App\Http\Requests\UpdateMaintenanceRecordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use App\Services\MaintenanceService;
use Illuminate\Support\Facades\Gate;
use App\Models\Part;
use App\Enums\VehicleStatus;
use App\Models\AssetDefect;
use App\Models\DefectType;
use App\Models\MaintenanceVisit;
use Illuminate\Support\Facades\DB;
use App\Models\MaintenanceRecordDefect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Warehouse;

class MaintenanceRecordController extends Controller
{

    public function index(Request $request): View
    {
        // 1. Read filter values

        $search = $request->string('search')->trim()->toString();

        $status = $request->string('status')->trim()->toString();

        $type = $request->string('type')->trim()->toString();

        $vehicleId = $request->integer('vehicle_id');

        $period = $request->input('period');

        $from = $request->input('from');

        $to = $request->input('to');


        // 2. Vehicle maintenance records only

        $query = MaintenanceRecord::query()
            ->with([
                'vehicle',
                'maintenanceParts.part',
            ])
            ->whereNotNull('vehicle_id')
            ->whereNull('crane_id');


        // 3. Search

        if ($search !== '') {
            $query->where(function ($query) use ($search) {

                $query->where('title', 'like', "%{$search}%")

                    ->orWhere('description', 'like', "%{$search}%")

                    ->orWhere('service_provider', 'like', "%{$search}%")

                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {

                        $vehicleQuery
                            ->where('vehicle_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }


        // 4. Filter by vehicle

        if ($vehicleId > 0) {
            $query->where('vehicle_id', $vehicleId);
        }


        // 5. Filter by maintenance status

        if ($status !== '') {
            $query->where('status', $status);
        }


        // 6. Filter by maintenance type

        if ($type !== '') {
            $query->where('type', $type);
        }


        // 7. Filter by reporting period

        switch ($period) {

            case 'today':
                $query->whereDate('reported_at', today());
                break;

            case 'yesterday':
                $query->whereDate('reported_at', today()->subDay());
                break;

            case 'this_month':
                $query->whereBetween('reported_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ]);
                break;

            case 'last_month':
                $query->whereBetween('reported_at', [
                    now()->subMonthNoOverflow()->startOfMonth(),
                    now()->subMonthNoOverflow()->endOfMonth(),
                ]);
                break;

            case 'this_year':
                $query->whereBetween('reported_at', [
                    now()->startOfYear(),
                    now()->endOfYear(),
                ]);
                break;

            case 'last_year':
                $query->whereBetween('reported_at', [
                    now()->subYearNoOverflow()->startOfYear(),
                    now()->subYearNoOverflow()->endOfYear(),
                ]);
                break;

            case 'custom':
                // Custom date range is handled below.
                break;
        }


        // 8. Custom date range

        if ($period === 'custom') {

            if ($from) {
                $query->whereDate('reported_at', '>=', $from);
            }

            if ($to) {
                $query->whereDate('reported_at', '<=', $to);
            }
        } else {

            // Preserve direct date filters if supplied independently.
            if ($from) {
                $query->whereDate('reported_at', '>=', $from);
            }

            if ($to) {
                $query->whereDate('reported_at', '<=', $to);
            }
        }


        // 9. Pagination

        $maintenanceRecords = $query
            ->latest('reported_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();


        // 10. Vehicle dropdown

        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get([
                'id',
                'vehicle_code',
                'name',
            ]);


        // 11. AJAX response

        if ($request->ajax()) {

            return view(
                'maintenance.partials.table',
                compact('maintenanceRecords')
            );
        }


        // 12. Full page response

        return view('maintenance.index', [

            'maintenanceRecords' => $maintenanceRecords,

            'search' => $search,

            'status' => $status,

            'type' => $type,

            'vehicleId' => $vehicleId,

            'period' => $period,

            'from' => $from,

            'to' => $to,

            'statuses' => MaintenanceStatus::cases(),

            'types' => MaintenanceType::cases(),

            'vehicles' => $vehicles,

        ]);
    }


    public function create(Request $request): View
    {
        $selectedVehicle = null;
        $selectedSchedule = null;
        $schedules = collect();

        /* Vehicle selection */

        if ($request->filled('vehicle_id')) {
            $selectedVehicle = Vehicle::find(
                $request->integer('vehicle_id')
            );

            if ($selectedVehicle) {
                $schedules = $selectedVehicle
                    ->maintenanceSchedules()
                    ->where('is_active', true)
                    ->orderBy('title')
                    ->get();
            }
        }

        /*
        | Schedule selectio
        | The dashboard will send schedule_id.
        | Example:
        | /maintenance/create?vehicle_id=1&schedule_id=5
        */

        if ($request->filled('schedule_id')) {
            $selectedSchedule =
                \App\Models\MaintenanceSchedule::query()
                ->with('vehicle')
                ->where('id', $request->integer('schedule_id'))
                ->where('is_active', true)
                ->first();

            if (!$selectedSchedule) {
                abort(404);
            }

            /* If no vehicle was supplied, get it from the schedule. */

            $selectedVehicle ??= $selectedSchedule->vehicle;

            /* Make sure the selected schedule belongs to the selected vehicle. */

            if (
                !$selectedVehicle
                || $selectedSchedule->vehicle_id
                !== $selectedVehicle->id
            ) {
                abort(404);
            }

            /*
            | Load schedules for the selected vehicle.
            | This is important when the user arrives from the dashboard
            | using only schedule_id.
            */

            $schedules = $selectedVehicle
                ->maintenanceSchedules()
                ->where('is_active', true)
                ->orderBy('title')
                ->get();
        }

        return view('maintenance.create', [
            'vehicles' => Vehicle::where('status', '!=', VehicleStatus::OutOfService->value)
                ->orderBy('vehicle_code')
                ->get(),
            'selectedVehicle' => $selectedVehicle,

            'selectedSchedule' => $selectedSchedule,

            'schedules' => $schedules,

            'types' => MaintenanceType::cases(),

            'statuses' => MaintenanceStatus::cases(),

            'defectTypes' => DefectType::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(
        StoreMaintenanceRecordRequest $request,
        MaintenanceService $maintenanceService
    ): RedirectResponse {
        $data = $request->validated();

        $data['status'] = MaintenanceStatus::Pending;

        $maintenance = $maintenanceService->create($data);

        return redirect()
            ->route('maintenance.index')
            ->with(
                'success',
                'Maintenance record created successfully.'
            );
    }

    public function storeVisit(
        Request $request,
        MaintenanceRecord $maintenance
    ) {
        Gate::authorize('update', $maintenance);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $visit = DB::transaction(function () use ($maintenance, $validated, $request) {

            $lockedMaintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            if ($lockedMaintenance->status !== MaintenanceStatus::InProgress) {
                throw ValidationException::withMessages([
                    'visit' => 'Visits can only be added when maintenance is In Progress.',
                ]);
            }

            if (
                $lockedMaintenance->visits()
                ->where('status', 'in_progress')
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'visit' => 'Please complete the current visit before creating another visit.',
                ]);
            }

            $nextVisitNumber = (int) $lockedMaintenance->visits()
                ->max('visit_number') + 1;

            $visit = $lockedMaintenance->visits()->create([
                'visit_number' => $nextVisitNumber,
                'status' => 'in_progress',
                'technician_id' => $request->user()->id,
                'started_at' => now(),
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $unresolvedDefects = MaintenanceRecordDefect::query()
                ->where('maintenance_record_id', $lockedMaintenance->id)
                ->where(function ($query) {
                    $query->whereNull('repair_outcome')
                        ->orWhere('repair_outcome', '!=', 'resolved');
                })
                ->get();

            $visit->recordDefects()->sync(
                $unresolvedDefects->modelKeys()
            );

            return $visit;
        });

        $visit->load([
            'technician',
            'recordDefects.assetDefect.defectType',
            'recordDefects.repairWorks.maintenanceParts.part',
            'recordDefects.attachments.uploader',
            'recordDefects.repairWorks.attachments.uploader',
        ]);

        if ($request->expectsJson()) {

            $visitHtml = view('maintenance.partials.visit-card', [
                'maintenance' => $maintenance,
                'visit' => $visit,

                'parts' => Part::query()
                    ->where('is_active', true)
                    ->where('is_stock_tracked', true)
                    ->orderBy('name')
                    ->get(),

                'warehouses' => Warehouse::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name']),

                'canUpdate' => true,
                'isInProgress' => true,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Maintenance visit created successfully.',
                'visit' => [
                    'id' => $visit->id,
                    'visit_number' => $visit->visit_number,
                    'status' => $visit->status,
                ],
                'visit_html' => $visitHtml,
                'has_active_visit' => true,
            ], 201);
        }

        return redirect()
            ->route('maintenance.show', $maintenance)
            ->with('success', 'Maintenance visit created successfully.');
    }

    public function completeVisit(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit
    ) {
        Gate::authorize('update', $maintenance);

        abort_unless(
            $visit->maintenance_record_id === $maintenance->id,
            404
        );

        DB::transaction(function () use ($maintenance, $visit) {

            $lockedMaintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            if ($lockedMaintenance->status !== MaintenanceStatus::InProgress) {
                throw ValidationException::withMessages([
                    'visit' => 'This maintenance record is not In Progress.',
                ]);
            }

            $lockedVisit = MaintenanceVisit::query()
                ->where('maintenance_record_id', $lockedMaintenance->id)
                ->lockForUpdate()
                ->findOrFail($visit->id);

            if ($lockedVisit->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'visit' => 'This visit has already been completed.',
                ]);
            }

            $lockedVisit->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        });

        $visit->refresh();

        $visit->load([
            'technician',
            'recordDefects.assetDefect.defectType',
            'recordDefects.repairWorks.maintenanceParts.part',
            'recordDefects.attachments.uploader',
            'recordDefects.repairWorks.attachments.uploader',
        ]);

        if ($request->expectsJson()) {

            $visitHtml = view('maintenance.partials.visit-card', [
                'maintenance' => $maintenance,
                'visit' => $visit,

                'parts' => Part::query()
                    ->where('is_active', true)
                    ->where('is_stock_tracked', true)
                    ->orderBy('name')
                    ->get(),

                'warehouses' => Warehouse::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name']),

                'canUpdate' => true,
                'isInProgress' => true,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Maintenance visit completed successfully.',
                'visit' => [
                    'id' => $visit->id,
                    'visit_number' => $visit->visit_number,
                    'status' => $visit->status,
                ],
                'visit_html' => $visitHtml,
                'has_active_visit' => false,
            ]);
        }

        return redirect()
            ->route('maintenance.show', $maintenance)
            ->with('success', 'Maintenance visit completed successfully.');
    }

    public function show(
        MaintenanceRecord $maintenance
    ): View {
        $maintenance->load([
            'vehicle',
            'audits.user',
            'attachments.uploader',
            'maintenanceParts.part',

            'recordDefects.assetDefect.defectType',
            'recordDefects.repairWorks.maintenanceParts.part',

            'visits.technician',
            'visits.repairWorks.maintenanceRecordDefect.assetDefect',
            'visits.repairWorks.maintenanceParts.part',

            'visits.recordDefects.assetDefect.defectType',
            'visits.recordDefects.repairWorks.maintenanceParts.part',
            'visits.recordDefects.attachments.uploader',
            'visits.recordDefects.repairWorks.attachments.uploader',
        ]);

        $maintenance->loadMissing([
            'visits.attachments.uploader',
        ]);

        $parts = Part::query()
            ->with('partUnit:id,name,abbreviation')
            ->where('is_active', true)
            ->where('is_stock_tracked', true)
            ->orderBy('name')
            ->get([
                'id',
                'part_code',
                'name',
                'default_sale_price',
                'is_active',
                'is_stock_tracked',
                'unit_id',
            ]);

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $hasActiveVisit = $maintenance->visits()
            ->where('status', 'in_progress')
            ->exists();

        return view(
            'maintenance.show',
            compact('maintenance', 'parts', 'warehouses', 'hasActiveVisit')
        );
    }

    public function edit(
        MaintenanceRecord $maintenance
    ): View {
        return view('maintenance.edit', [
            'maintenance' => $maintenance,
            'vehicles' => Vehicle::orderBy('vehicle_code')->get(),
            'types' => MaintenanceType::cases(),
            'statuses' => $maintenance->status
                ->allowedNextStatuses(),
        ]);
    }

    public function update(
        UpdateMaintenanceRecordRequest $request,
        MaintenanceRecord $maintenance,
        MaintenanceService $maintenanceService
    ): RedirectResponse {
        $maintenanceService->update(
            $maintenance,
            $request->validated()
        );

        return redirect()
            ->route('maintenance.show', $maintenance)
            ->with(
                'success',
                'Maintenance record updated successfully.'
            );
    }

    public function destroy(
        MaintenanceRecord $maintenance,
        MaintenanceService $maintenanceService
    ): RedirectResponse {
        Gate::authorize('delete', $maintenance);
        $maintenanceService->delete($maintenance);

        return redirect()
            ->route('maintenance.index')
            ->with(
                'success',
                'Maintenance record deleted successfully.'
            );
    }

    public function availableDefects(Vehicle $vehicle)
    {
        $defects = AssetDefect::query()
            ->where('vehicle_id', $vehicle->id)

            // Include all registered defects.
            // Do not hide defects with unresolved occurrences.
            ->with('defectType:id,name')

            // Count every occurrence in maintenance records.
            ->withCount([
                'maintenanceRecordDefects as occurrences_count',
            ])

            // Count unresolved occurrences in active maintenance records.
            ->withCount([
                'maintenanceRecordDefects as unresolved_occurrences_count' => function ($query) {
                    $query
                        ->where(function ($query) {
                            $query->whereNull('repair_outcome')
                                ->orWhere('repair_outcome', '!=', 'resolved');
                        })
                        ->whereHas('maintenanceRecord', function ($maintenanceQuery) {
                            $maintenanceQuery->whereIn('status', [
                                MaintenanceStatus::Pending->value,
                                MaintenanceStatus::InProgress->value,
                            ]);
                        });
                },
            ])

            ->orderBy('defect_type_id')
            ->orderBy('title')
            ->get([
                'id',
                'vehicle_id',
                'defect_type_id',
                'title',
                'description',
                'status',
                'reported_at',
            ]);

        return response()->json(
            $defects->map(fn($defect) => [
                'id' => $defect->id,
                'title' => $defect->title,
                'description' => $defect->description,
                'status' => $defect->status,
                'reported_at' => $defect->reported_at?->format('d M Y'),

                'defect_type_id' => $defect->defect_type_id,
                'defect_type' => $defect->defectType?->name,

                'occurrences_count' => (int) $defect->occurrences_count,
                'unresolved_occurrences_count' => (int) $defect->unresolved_occurrences_count,

                'has_unresolved_occurrence' => $defect->unresolved_occurrences_count > 0,
            ])
        );
    }

    //update the repair outcome of a defect occurrence and synchronize the status of the registered asset defect.
    public function updateDefectOutcome(
        Request $request,
        MaintenanceRecord $maintenance,
        MaintenanceVisit $visit,
        MaintenanceRecordDefect $recordDefect
    ) {
        Gate::authorize('update', $maintenance);

        // Only final outcomes can be submitted.
        $validated = $request->validate([
            'repair_outcome' => [
                'required',
                Rule::in(['resolved', 'deferred', 'unable_to_repair']),
            ],
            'outcome_remarks' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use ($maintenance, $visit, $recordDefect, $validated) {
            // 1. Lock the maintenance report.
            $lockedMaintenance = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenance->id);

            // 2. Confirm this visit belongs to this maintenance report.
            $lockedVisit = MaintenanceVisit::query()
                ->where('maintenance_record_id', $lockedMaintenance->id)
                ->lockForUpdate()
                ->findOrFail($visit->id);

            // 3. Confirm the defect occurrence belongs to this report.
            $lockedDefect = MaintenanceRecordDefect::query()
                ->where('maintenance_record_id', $lockedMaintenance->id)
                ->lockForUpdate()
                ->findOrFail($recordDefect->id);

            // 4. Confirm the defect is assigned to this visit.
            $isAssignedToVisit = $lockedVisit->recordDefects()
                ->whereKey($lockedDefect->id)
                ->exists();

            if (!$isAssignedToVisit) {
                throw ValidationException::withMessages([
                    'repair_outcome' =>
                    'This defect is not assigned to the selected visit.',
                ]);
            }

            // 5. Only allow changes during an active maintenance visit.
            if (
                $lockedMaintenance->status !== MaintenanceStatus::InProgress ||
                $lockedVisit->status !== 'in_progress'
            ) {
                throw ValidationException::withMessages([
                    'repair_outcome' =>
                    'Defect outcomes can only be updated during an active maintenance visit.',
                ]);
            }

            //6. A resolved defect occurrence is permanently read-only.If the problem happens again, create a new recurrence.
            if ($lockedDefect->repair_outcome === 'resolved') {
                throw ValidationException::withMessages([
                    'repair_outcome' =>
                    'This defect has already been resolved. Record a new recurrence if the problem happens again.',
                ]);
            }

            // Only these outcomes can be finalized.
            if (
                !in_array($lockedDefect->repair_outcome, [
                    'in_progress',
                    'unable_to_repair',
                    'deferred',
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'repair_outcome' =>
                    'This defect occurrence cannot be updated.',
                ]);
            }

            // 7. Save the final outcome.
            $lockedDefect->update([
                'repair_outcome' => $validated['repair_outcome'],
                'outcome_remarks' => $validated['outcome_remarks'] ?? null,
                'outcome_recorded_at' => now(),
            ]);

            // 8. Lock the reusable registered vehicle defect.
            $assetDefect = AssetDefect::query()
                ->lockForUpdate()
                ->findOrFail($lockedDefect->asset_defect_id);

            // 9. Check whether any occurrence is still unresolved.
            // Check all unresolved occurrences for this registered defect.
            $unresolvedOccurrences = $assetDefect
                ->maintenanceRecordDefects()
                ->where(function ($query) {
                    $query->whereNull('repair_outcome')
                        ->orWhere('repair_outcome', '!=', 'resolved');
                });

            $hasUnresolvedOccurrences = (clone $unresolvedOccurrences)->exists();

            $hasInProgressOccurrences = (clone $unresolvedOccurrences)
                ->where('repair_outcome', 'in_progress')
                ->exists();

            $hasUnableToRepairOccurrences = (clone $unresolvedOccurrences)
                ->where('repair_outcome', 'unable_to_repair')
                ->exists();

            $hasDeferredOccurrences = (clone $unresolvedOccurrences)
                ->where('repair_outcome', 'deferred')
                ->exists();

            // Synchronize the registered asset defect status.
            if (!$hasUnresolvedOccurrences) {
                $assetDefect->update([
                    'status' => 'resolved',
                    'resolved_at' => now(),
                ]);
            } else {
                $status = match (true) {
                    $hasInProgressOccurrences => 'in_progress',

                    $hasUnableToRepairOccurrences => 'open',

                    $hasDeferredOccurrences => 'deferred',

                    default => 'open',
                };

                $assetDefect->update([
                    'status' => $status,
                    'resolved_at' => null,
                ]);
            }
        });

        // 11. Reload the saved occurrence for the AJAX response.
        $recordDefect->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Defect outcome updated successfully.',
                'repair_outcome' => $recordDefect->repair_outcome,
                'outcome_remarks' => $recordDefect->outcome_remarks,
                'outcome_recorded_at' => $recordDefect->outcome_recorded_at,
            ]);
        }

        return back()->with(
            'success',
            'Defect outcome updated successfully.'
        );
    }
}
