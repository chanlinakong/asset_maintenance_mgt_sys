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
use App\Enums\InspectionStatus;
use App\Enums\InspectionType;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Models\Crane;
use App\Services\InspectionChecklistService;
use Illuminate\Validation\Rule;

class InspectionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly InspectionService $inspectionService,
        private readonly InspectionChecklistService $checklistService
    ) {}
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inspection::class);

    /*
    | Determine Inspection Module
    */

        $assetType = $request->input('asset_type', 'vehicle');

        abort_unless(
            in_array($assetType, ['vehicle', 'crane'], true),
            404
        );

        $isCranePage = $assetType === 'crane';

        /*
    | Base Query
    */

        $query = Inspection::query()
            ->where('asset_type', $assetType)
            ->with([
                'vehicle',
                'crane',
                'inspector',
            ])
            ->withCount([
                'findings',
                'checklistResults',
            ]);

    /*
    | Normalize Filter Values
    */

        $search = $request->string('search')->trim()->toString();

        $status = $request->input('status') ?: null;

        $inspectionType = $isCranePage
            ? ($request->input('inspection_type') ?: null)
            : null;

        $craneType = $isCranePage
            ? ($request->input('crane_type') ?: '')
            : '';

        $from = $request->input('from') ?: null;

        $to = $request->input('to') ?: null;

        $inspectorId = $request->input('inspector_id') ?: null;

    /*
    | Search Filter
    */

        if ($search !== '') {
            $query->where(function ($builder) use ($search, $isCranePage) {

                $builder->where(
                    'inspection_no',
                    'like',
                    "%{$search}%"
                );

                if ($isCranePage) {
                    $builder->orWhereHas('crane', function ($q) use ($search) {
                        $q->where('crane_code', 'like', "%{$search}%")
                            ->orWhere('crane_name', 'like', "%{$search}%")
                            ->orWhere('serial_number', 'like', "%{$search}%");
                    });
                } else {
                    $builder->orWhereHas('vehicle', function ($q) use ($search) {
                        $q->where('vehicle_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%");
                    });
                }
            });
        }

    /*
    | Status Filter
    */

        if ($status !== null) {
            $query->where('status', $status);
        }

    /*
    | Crane Type Filter (FCC / TCC)
    */

        if ($isCranePage) {
            if (in_array($craneType, ['FCC', 'TCC'], true)) {
                $query->whereHas('crane', function ($q) use ($craneType) {
                    $q->where('crane_type', $craneType);
                });
            } else {
                $craneType = '';
            }
        }

    /*
    | Inspection Type Filter (Crane Only)
    */

        if ($isCranePage && $inspectionType !== null) {
            $query->where('inspection_type', $inspectionType);
        }

    /*
    | Date Filters
    */

        if ($from !== null) {
            $query->whereDate('inspection_date', '>=', $from);
        }

        if ($to !== null) {
            $query->whereDate('inspection_date', '<=', $to);
        }

    /*
    | Inspector Filter
    */

        if ($inspectorId !== null) {
            $query->where('inspected_by', $inspectorId);
        }

    /*
    | Results and Pagination
    */

        $inspections = $query
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

    /*
    | Summary Cards
    |
    | Statistics are separated by module.
    | They show overall vehicle or crane statistics,
    | regardless of the currently selected filters.
    |
    */

        $summaryQuery = Inspection::query()
            ->where('asset_type', $assetType);

        $summary = [
            'total' => (clone $summaryQuery)->count(),

            'draft' => (clone $summaryQuery)
                ->where('status', InspectionStatus::Draft->value)
                ->count(),

            'submitted' => (clone $summaryQuery)
                ->where('status', InspectionStatus::Submitted->value)
                ->count(),

            'returned' => (clone $summaryQuery)
                ->where('status', InspectionStatus::Returned->value)
                ->count(),

            'maintenance_required' => (clone $summaryQuery)
                ->where('status', InspectionStatus::MaintenanceRequired->value)
                ->count(),
        ];

    /*
    | Filter Options
    */

        $inspectionTypes = $isCranePage
            ? InspectionType::cases()
            : [];

        $statuses = InspectionStatus::cases();

        $inspectors = User::query()
            ->whereHas('inspections', function ($q) use ($assetType) {
                $q->where('asset_type', $assetType);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

    /*
    | Filter Values for Blade
    */

        $filters = [
            'search' => $search,
            'status' => $status ?? '',
            'assetType' => $assetType,
            'inspectionType' => $inspectionType ?? '',
            'craneType' => $craneType,
            'from' => $from ?? '',
            'to' => $to ?? '',
            'inspectorId' => $inspectorId ?? '',
        ];

    /*
    | AJAX Response
    */

        if ($request->ajax()) {
            return view('inspections.partials.table', compact(
                'inspections',
                'isCranePage'
            ));
        }

    /*
    | Full Page Response
    */

        return view(
            $isCranePage
                ? 'crane-inspections.index'
                : 'inspections.index',
            compact(
                'inspections',
                'summary',
                'filters',
                'statuses',
                'inspectionTypes',
                'inspectors',
                'isCranePage'
            )
        );
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Inspection::class);

        $assetType = old(
            'asset_type',
            $request->query('asset_type', Inspection::ASSET_TYPE_VEHICLE)
        );

        abort_unless(
            in_array($assetType, [
                Inspection::ASSET_TYPE_VEHICLE,
                Inspection::ASSET_TYPE_CRANE,
            ], true),
            404
        );

        $craneType = old(
            'crane_type',
            $request->query('crane_type')
        );

        if ($assetType === Inspection::ASSET_TYPE_CRANE) {
            abort_unless(
                in_array($craneType, Crane::CRANE_TYPES, true),
                404
            );
        } else {
            $craneType = null;
        }

        $vehicles = collect();
        $cranes = collect();

        if ($assetType === Inspection::ASSET_TYPE_VEHICLE) {
            $vehicles = Vehicle::query()
                ->orderBy('vehicle_code')
                ->get();
        } else {
            $cranes = Crane::query()
                ->where('crane_type', $craneType)
                ->orderBy('crane_code')
                ->get();
        }

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $inspectionType = old(
            'inspection_type',
            $request->query('inspection_type')
        );

        $checklistGroups = [];

        if ($assetType === Inspection::ASSET_TYPE_VEHICLE) {

            $checklistGroups = $this->checklistService->getChecklist(
                $assetType
            );
        } elseif (
            in_array(
                $inspectionType,
                array_map(
                    fn(InspectionType $type) => $type->value,
                    InspectionType::cases()
                ),
                true
            )
        ) {

            $checklistGroups = $this->checklistService->getChecklist(
                $assetType,
                $craneType,
                $inspectionType
            );
        }

        return view('inspections.create', compact(
            'assetType',
            'craneType',
            'inspectionType',
            'vehicles',
            'cranes',
            'defectTypes',
            'checklistGroups'
        ));
    }
    public function store(StoreInspectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->validateFindingPhotoCounts(
            new Inspection(),
            $validated['findings'] ?? []
        );

        $inspection = $this->inspectionService->createDraft(
            $validated,
            $request->user()
        );

        $newFindingIds = $inspection->findings()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->storeFindingPhotos(
            $inspection,
            $validated['findings'] ?? [],
            $request->user()->id,
            $newFindingIds
        );

        if ($request->boolean('submit_for_review')) {
            $this->authorize('submit', $inspection);

            $inspection = $this->inspectionService->submit($inspection);
        }

        return redirect()
            ->route('inspections.show', $inspection)
            ->with(
                'success',
                $request->boolean('submit_for_review')
                    ? 'Inspection submitted for review successfully.'
                    : 'Inspection draft saved successfully.'
            );
    }

    public function update(
        UpdateInspectionRequest $request,
        Inspection $inspection
    ): RedirectResponse {
        $validated = $request->validated();

        $this->validateFindingPhotoCounts(
            $inspection,
            $validated['findings'] ?? [],
            true
        );

        $previousFindingIds = $inspection->findings()
            ->pluck('id')
            ->all();

        $inspection = $this->inspectionService->updateDraft(
            $inspection,
            $validated,
        );

        $newFindingIds = $inspection->findings()
            ->whereNotIn('id', $previousFindingIds)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->storeFindingPhotos(
            $inspection,
            $validated['findings'] ?? [],
            $request->user()->id,
            $newFindingIds
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection draft updated successfully.');
    }

    public function show(Inspection $inspection)
    {
        $inspection->load([
            'vehicle',
            'crane',
            'inspector',
            'findings.defectType',
            'findings.assetDefect',
            'findings.attachments',
            'checklistResults.defectType',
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
            'crane',
            'findings.defectType',
            'findings.assetDefect',
            'findings.previousDefect',
            'findings.attachments',
            'checklistResults',
        ]);

        $assetType = $inspection->asset_type;
        $craneType = null;

        $assignedCrane = null;

        $vehicles = collect();
        $cranes = collect();

        if ($inspection->isVehicleInspection()) {
            $vehicles = Vehicle::query()
                ->orderBy('vehicle_code')
                ->get();
        }

        if ($inspection->isCraneInspection()) {
            $assignedCrane = Crane::withTrashed()
                ->findOrFail($inspection->crane_id);

            $craneType = $assignedCrane->crane_type;

            // Only the originally assigned crane is selectable during editing.
            $cranes = collect([$assignedCrane]);
        }

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $checklistGroups = $this->checklistService->getChecklist(
            $assetType,
            $craneType,
            $inspection->inspection_type
        );

        $checklistGroups = $this->mergeHistoricalChecklistItems(
            $checklistGroups,
            $inspection
        );

        $inspectionType = $inspection->inspection_type;

        return view('inspections.edit', compact(
            'inspection',
            'assetType',
            'craneType',
            'inspectionType',
            'vehicles',
            'cranes',
            'assignedCrane',
            'defectTypes',
            'checklistGroups'
        ));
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

        if ($inspection->isVehicleInspection()) {
            abort_unless(
                $inspection->vehicle_id !== null
                    && $inspection->crane_id === null,
                422,
                'This inspection has an invalid vehicle relationship.'
            );
        } elseif ($inspection->isCraneInspection()) {
            abort_unless(
                $inspection->crane_id !== null
                    && $inspection->vehicle_id === null,
                422,
                'This inspection has an invalid crane relationship.'
            );
        } else {
            abort(422, 'Unsupported inspection asset type.');
        }

        $assetType = $request->query(
            'asset_type',
            $inspection->asset_type
        );

        abort_unless(
            $assetType === $inspection->asset_type,
            422,
            'The selected asset type does not match this inspection.'
        );

        if ($inspection->isVehicleInspection()) {
            $vehicleId = $request->query(
                'vehicle_id',
                $inspection->vehicle_id
            );

            abort_unless(
                (int) $vehicleId === (int) $inspection->vehicle_id,
                422,
                'The selected vehicle does not match this inspection.'
            );

            $assetColumn = 'vehicle_id';
            $assetId = $inspection->vehicle_id;
        } else {
            $craneId = $request->query(
                'crane_id',
                $inspection->crane_id
            );

            abort_unless(
                (int) $craneId === (int) $inspection->crane_id,
                422,
                'The selected crane does not match this inspection.'
            );

            $assetColumn = 'crane_id';
            $assetId = $inspection->crane_id;
        }

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where($assetColumn, $assetId)
            ->whereNull(
                $assetColumn === 'vehicle_id' ? 'crane_id' : 'vehicle_id'
            )
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where($assetColumn, $assetId)
            ->whereNull(
                $assetColumn === 'vehicle_id' ? 'crane_id' : 'vehicle_id'
            )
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

    public function craneDefects(Crane $crane)
    {
        $this->authorize('create', Inspection::class);

        abort_unless(
            in_array($crane->crane_type, Crane::CRANE_TYPES, true),
            404
        );

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('crane_id', $crane->id)
            ->whereNull('vehicle_id')
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('crane_id', $crane->id)
            ->whereNull('vehicle_id')
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }

    //a new inspection does not have an inspection ID yet, so the create form cannot use an endpoint that requires an existing inspection.
    public function vehicleDefects(Vehicle $vehicle)
    {
        $this->authorize('create', Inspection::class);

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('crane_id')
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->whereNull('crane_id')
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }

    /**
     * Store photographs and associate them with their inspection findings.
     * This method saves the uploaded image files and creates their database records in inspection_attachments
     * Existing findings are matched by their database ID.
     * Newly created findings are matched in the same order as the submitted data.
     */
    private function storeFindingPhotos(
        Inspection $inspection,
        array $findingsData,
        int $uploadedBy,
        array $newFindingIds = []
    ): void {
        $newFindingIds = array_values($newFindingIds);
        $newFindingIndex = 0;

        foreach (array_values($findingsData) as $findingData) {
            // Find an existing finding belonging to this inspection.
            if (!empty($findingData['id'])) {
                $finding = $inspection->findings()
                    ->whereKey($findingData['id'])
                    ->first();
            } else {
                // Match newly created findings in their original submission order.
                $newFindingId = $newFindingIds[$newFindingIndex] ?? null;
                $newFindingIndex++;

                $finding = $newFindingId
                    ? $inspection->findings()
                    ->whereKey($newFindingId)
                    ->first()
                    : null;
            }

            $photos = $findingData['photos'] ?? [];

            // Do not silently discard files if a finding cannot be matched.
            if (!$finding && count($photos) > 0) {
                throw new \RuntimeException(
                    'Unable to associate uploaded photographs with an inspection finding.'
                );
            }

            if (!$finding) {
                continue;
            }

            foreach ($photos as $photo) {
                if (!$photo instanceof UploadedFile || !$photo->isValid()) {
                    throw new \RuntimeException(
                        'An inspection photograph could not be uploaded successfully.'
                    );
                }

                // Store the physical image on Laravel's public disk.
                $path = $photo->store(
                    "inspection-attachments/{$inspection->id}",
                    'public'
                );

                try {
                    // Save the image metadata against the correct finding.
                    $finding->attachments()->create([
                        'uploaded_by' => $uploadedBy,
                        'file_name' => $photo->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $photo->getMimeType(),
                        'file_size' => $photo->getSize(),
                        'attachment_type' => 'photo',
                    ]);
                } catch (\Throwable $exception) {
                    // Remove the physical file if its database record cannot be created.
                    Storage::disk('public')->delete($path);

                    throw $exception;
                }
            }
        }
    }

    private function validateFindingPhotoCounts(
        Inspection $inspection,
        array $findings,
        bool $isUpdate = false
    ): void {
        foreach ($findings as $index => $findingData) {
            $findingId = $findingData['id'] ?? null;

            $existingCount = 0;

            if ($isUpdate && $findingId) {
                $finding = $inspection->findings()
                    ->whereKey($findingId)
                    ->first();

                if (!$finding) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "findings.{$index}.id" => 'The selected finding does not belong to this inspection.',
                    ]);
                }

                $existingCount = $finding->attachments()
                    ->where('attachment_type', 'photo')
                    ->count();
            }

            $newCount = count($findingData['photos'] ?? []);

            if (($existingCount + $newCount) > 5) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "findings.{$index}.photos" => 'Each finding can have a maximum of 5 photographs, including previously uploaded photographs.',
                ]);
            }
        }
    }

    /**
     * Merge previously saved checklist titles into the current checklist.
     *
     * This ensures historical inspection answers remain visible even if
     * their titles are no longer present in asset_defects.
     */
    private function mergeHistoricalChecklistItems(
        array $checklistGroups,
        Inspection $inspection
    ): array {
        $groupsByType = collect($checklistGroups)
            ->keyBy('id');

        foreach ($inspection->checklistResults as $result) {
            $defectTypeId = (int) $result->defect_type_id;
            $title = $result->title_snapshot;

            if (!$groupsByType->has($defectTypeId)) {
                $groupsByType->put($defectTypeId, [
                    'id' => $defectTypeId,
                    'name' => $result->defectType?->name
                        ?? 'Previously recorded defect type',
                    'items' => [],
                ]);
            }

            $group = $groupsByType->get($defectTypeId);

            $alreadyExists = collect($group['items'])
                ->contains(fn($item) => $item['title'] === $title);

            if (!$alreadyExists) {
                $group['items'][] = [
                    'title' => $title,
                ];

                $groupsByType->put($defectTypeId, $group);
            }
        }

        return $groupsByType
            ->sortBy('name')
            ->map(function ($group) {
                $group['items'] = collect($group['items'])
                    ->sortBy('title')
                    ->values()
                    ->all();

                return $group;
            })
            ->values()
            ->all();
    }

    /**
     * Display vehicle inspections only.
     */
    public function vehicleIndex(Request $request)
    {
        $request->merge([
            'asset_type' => 'vehicle',
        ]);

        return $this->index($request);
    }

    /**
     * Display crane inspections only.
     */
    public function craneIndex(Request $request)
    {
        $request->merge([
            'asset_type' => 'crane',
        ]);

        return $this->index($request);
    }

    public function checklist(Request $request)
    {
        $validated = $request->validate([
            'asset_type' => [
                'required',
                Rule::in([
                    Inspection::ASSET_TYPE_VEHICLE,
                    Inspection::ASSET_TYPE_CRANE,
                ]),
            ],
            'crane_type' => [
                Rule::requiredIf(
                    fn() => $request->input('asset_type') === Inspection::ASSET_TYPE_CRANE
                ),
                'nullable',
                Rule::in(Crane::CRANE_TYPES),
            ],
            'inspection_type' => [
                Rule::requiredIf(
                    fn() => $request->input('asset_type') === Inspection::ASSET_TYPE_CRANE
                ),
                'nullable',
                Rule::enum(InspectionType::class),
            ],
        ]);

        $groups = $this->checklistService->getChecklist(
            $validated['asset_type'],
            $validated['crane_type'] ?? null,
            $validated['inspection_type'] ?? null
        );

        return response()->json([
            'checklist_groups' => $groups,
        ]);
    }
}
