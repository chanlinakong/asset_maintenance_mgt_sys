<?php

namespace App\Http\Controllers;

use App\Enums\InspectionDecision;
use App\Http\Requests\ReviewInspectionRequest;
use App\Http\Requests\StoreInspectionRequest;
use App\Http\Requests\UpdateInspectionRequest;
use App\Models\AssetDefect;
use App\Models\DefectType;
use App\Models\Inspection;
use App\Models\Vehicle;
use App\Services\InspectionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly InspectionService $inspectionService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inspection::class);

        $query = Inspection::query()
            ->with(['vehicle', 'inspector'])
            ->withCount('findings');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($builder) use ($search) {
                $builder->where('inspection_no', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                        $vehicleQuery->where('vehicle_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('inspection_type')) {
            $query->where(
                'inspection_type',
                $request->input('inspection_type')
            );
        }

        if ($request->filled('from')) {
            $query->whereDate(
                'inspection_date',
                '>=',
                $request->input('from')
            );
        }

        if ($request->filled('to')) {
            $query->whereDate(
                'inspection_date',
                '<=',
                $request->input('to')
            );
        }

        if ($request->filled('inspector_id')) {
            $query->where(
                'inspected_by',
                $request->input('inspector_id')
            );
        }

        $inspections = $query
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Inspection::count(),
            'draft' => Inspection::where('status', 'draft')->count(),
            'submitted' => Inspection::where('status', 'submitted')->count(),
            'returned' => Inspection::where('status', 'returned')->count(),
            'maintenance_required' => Inspection::where(
                'status',
                'maintenance_required'
            )->count(),
        ];

        return view('inspections.index', compact(
            'inspections',
            'summary'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Inspection::class);

        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get();

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inspections.create', compact(
            'vehicles',
            'defectTypes'
        ));
    }

    public function store(
        StoreInspectionRequest $request
    ): RedirectResponse {
        $inspection = $this->inspectionService->createDraft(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection draft created successfully.');
    }

    public function show(Inspection $inspection): View
    {
        $this->authorize('view', $inspection);

        $inspection->load([
            'vehicle',
            'inspector',
            'findings.defectType',
            'findings.assetDefect',
            'findings.previousDefect',
            'findings.attachments.uploader',
            'reviews.reviewer',
            'maintenanceRecord',
        ]);

        return view('inspections.show', compact('inspection'));
    }

    public function edit(Inspection $inspection): View
    {
        $this->authorize('update', $inspection);

        $inspection->load([
            'vehicle',
            'findings.defectType',
            'findings.assetDefect',
            'findings.previousDefect',
            'findings.attachments',
        ]);

        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get();

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inspections.edit', compact(
            'inspection',
            'vehicles',
            'defectTypes'
        ));
    }

    public function update(
        UpdateInspectionRequest $request,
        Inspection $inspection
    ): RedirectResponse {
        $inspection = $this->inspectionService->updateDraft(
            $inspection,
            $request->validated()
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection updated successfully.');
    }

    public function submit(
        Request $request,
        Inspection $inspection
    ): RedirectResponse {
        $this->authorize('submit', $inspection);

        $inspection = $this->inspectionService->submit($inspection);

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection submitted for review.');
    }

    public function review(
        ReviewInspectionRequest $request,
        Inspection $inspection
    ): RedirectResponse {
        $decision = InspectionDecision::from(
            $request->validated('decision')
        );

        $inspection = $this->inspectionService->review(
            $inspection,
            $request->user(),
            $decision,
            $request->validated('remark')
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection review recorded successfully.');
    }

    public function availableDefects(
        Request $request,
        Inspection $inspection
    ) {
        $this->authorize('view', $inspection);

        $vehicleId = $request->query('vehicle_id', $inspection->vehicle_id);

        abort_unless(
            (int) $vehicleId === (int) $inspection->vehicle_id,
            422,
            'The selected vehicle does not match this inspection.'
        );

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicleId)
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }

    public function destroy(Inspection $inspection): RedirectResponse
    {
        $this->authorize('delete', $inspection);

        $inspection->delete();

        return redirect()
            ->route('inspections.index')
            ->with('success', 'Inspection deleted successfully.');
    }

    //a new inspection does not have an inspection ID yet, so the create form cannot use an endpoint that requires an existing inspection.
    public function vehicleDefects(Vehicle $vehicle)
    {
        $this->authorize('create', Inspection::class);

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }
}
