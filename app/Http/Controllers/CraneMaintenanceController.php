<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceStatus;
use App\Enums\MaintenanceType;
use App\Models\Crane;
use App\Models\MaintenanceRecord;
use App\Models\Part;
use App\Models\Warehouse;
use App\Services\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\DefectType;

class CraneMaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceService $maintenanceService
    ) {}


    public function index(Request $request)
    {
        $query = MaintenanceRecord::query()
            ->with([
                'crane',
                'maintenanceParts.part',
            ])
            ->whereNotNull('crane_id')
            ->whereNull('vehicle_id');

        // Search maintenance title and crane information.
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('crane', function ($craneQuery) use ($search) {
                        $craneQuery
                            ->where('crane_code', 'like', "%{$search}%")
                            ->orWhere('crane_name', 'like', "%{$search}%")
                            ->orWhere('crane_type', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by crane.
        if ($request->filled('crane_id')) {
            $query->where('crane_id', $request->integer('crane_id'));
        }

        // Filter by maintenance type.
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        // Filter by maintenance status.
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by reporting period.
        if ($request->filled('period')) {
            switch ($request->input('period')) {
                case 'today':
                    $query->whereDate('reported_at', today());
                    break;

                case 'week':
                    $query->whereBetween('reported_at', [
                        now()->startOfWeek(),
                        now()->endOfWeek(),
                    ]);
                    break;

                case 'month':
                    $query->whereBetween('reported_at', [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ]);
                    break;
            }
        }

        // Paginate records.
        $maintenanceRecords = $query
            ->latest('reported_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Crane filter options.
        $cranes = Crane::query()
            ->orderBy('crane_code')
            ->get([
                'id',
                'crane_code',
                'crane_name',
                'crane_type',
            ]);

        // AJAX response.
        if ($request->ajax()) {
            return view(
                'crane-maintenance.partials.table',
                compact('maintenanceRecords')
            )->render();
        }

        return view('crane-maintenance.index', compact(
            'maintenanceRecords',
            'cranes'
        ));
    }


    public function create()
    {
        $cranes = Crane::query()
            ->where('status', '!=', Crane::STATUS_OUT_OF_SERVICE)
            ->orderBy('crane_code')
            ->get();

        $defectTypes = DefectType::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('crane-maintenance.create', [
            'cranes' => $cranes,
            'selectedCrane' => null,
            'defectTypes' => $defectTypes,
            'statuses' => MaintenanceStatus::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'crane_id' => [
                'required',
                'integer',
                Rule::exists('cranes', 'id')->whereNull('deleted_at'),
            ],

            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::enum(MaintenanceType::class)],

            'status' => [
                'required',
                Rule::enum(MaintenanceStatus::class),
            ],

            'reported_at' => ['required', 'date'],
            'service_provider' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],

            'defect_ids' => ['nullable', 'array'],
            'defect_ids.*' => [
                'integer',
                'distinct',
                'exists:asset_defects,id',
            ],

            'new_defects' => ['nullable', 'array'],
        ]);

        // Crane maintenance must never be submitted as vehicle maintenance.
        unset(
            $validated['vehicle_id'],
            $validated['service_kilometers'],
            $validated['maintenance_schedule_id']
        );

        $validated['vehicle_id'] = null;

        $maintenance = $this->maintenanceService->create($validated);

        return redirect()
            ->route('crane-maintenance.show', $maintenance)
            ->with('success', 'Crane maintenance record created successfully.');
    }


    public function show(MaintenanceRecord $maintenance)
    {
        $this->ensureCraneRecord($maintenance);

        $maintenance->load([
            'crane.customer',
            'customer',
            'maintenanceParts.part',
            'attachments',
            'audits',
            'visits.technician',
            'visits.recordDefects.assetDefect.defectType',
            'visits.recordDefects.repairWorks.maintenanceParts.part',
            'visits.repairWorks.maintenanceParts.part',
        ]);

        $warehouses = Warehouse::query()
            ->orderBy('name')
            ->get();

        $parts = Part::query()
            ->orderBy('name')
            ->get();

        $canUpdate = ! in_array($maintenance->status, [
            MaintenanceStatus::Completed,
            MaintenanceStatus::Cancelled,
        ], true);

        $isInProgress = $maintenance->status === MaintenanceStatus::InProgress;

        $isCompleted = $maintenance->status === MaintenanceStatus::Completed;

        return view('crane-maintenance.show', compact(
            'maintenance',
            'warehouses',
            'parts',
            'canUpdate',
            'isInProgress',
            'isCompleted'
        ));
    }

    public function edit(MaintenanceRecord $maintenance)
    {
        $this->ensureCraneRecord($maintenance);

        abort_if(
            in_array($maintenance->status, [
                MaintenanceStatus::Completed,
                MaintenanceStatus::Cancelled,
            ], true),
            403,
            'Completed or cancelled maintenance records cannot be edited.'
        );

        $maintenance->load([
            'crane.customer',
            'recordDefects.assetDefect',
        ]);

        $cranes = Crane::query()
            ->orderBy('crane_code')
            ->get();

        $defectTypes = DefectType::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('crane-maintenance.edit', [
            'maintenance' => $maintenance,
            'cranes' => $cranes,
            'selectedCrane' => $maintenance->crane,
            'defectTypes' => $defectTypes,
            'statuses' => MaintenanceStatus::cases(),
        ]);
    }

    public function update(Request $request, MaintenanceRecord $maintenance)
    {
        $this->ensureCraneRecord($maintenance);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'status' => ['required', Rule::enum(MaintenanceStatus::class)],
            'reported_at' => ['required', 'date'],
            'service_provider' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],

            'defect_ids' => ['nullable', 'array'],
            'defect_ids.*' => [
                'integer',
                'distinct',
                'exists:asset_defects,id',
            ],

            'new_defects' => ['nullable', 'array'],
        ]);

        // Asset identity is immutable during editing.
        $validated['crane_id'] = $maintenance->crane_id;
        $validated['vehicle_id'] = null;

        unset(
            $validated['service_kilometers'],
            $validated['maintenance_schedule_id']
        );

        $this->maintenanceService->update($maintenance, $validated);

        return redirect()
            ->route('crane-maintenance.show', $maintenance)
            ->with('success', 'Crane maintenance record updated successfully.');
    }

    public function destroy(MaintenanceRecord $maintenance)
    {
        $this->ensureCraneRecord($maintenance);

        abort_unless(
            Auth::user()->role->value === 'admin',
            403
        );

        $this->maintenanceService->delete($maintenance);

        return redirect()
            ->route('crane-maintenance.index')
            ->with('success', 'Crane maintenance record deleted successfully.');
    }

    private function ensureCraneRecord(MaintenanceRecord $maintenance): void
    {
        abort_unless(
            $maintenance->crane_id !== null
                && $maintenance->vehicle_id === null,
            404
        );
    }
}
